#!/bin/bash
set -euo pipefail
[[ "$PWD" == "$RUNNER_TEMP/site" && "$GITHUB_ACTIONS" == true ]]
sql() { mysql -uroot -proot jtest -Nse "$1"; }
feed=$(sql "SELECT location FROM qa_update_sites s JOIN qa_update_sites_extensions x USING(update_site_id) JOIN qa_extensions e USING(extension_id) WHERE e.element='pkg_en-GB' LIMIT 1")
echo "$feed"
curl -fsSL --retry 2 "$feed" -o ../list.xml
details=$(python -c "import xml.etree.ElementTree as E; print(E.parse('../list.xml').find('extension[@element=\"pkg_nb-NO\"]').get('detailsurl'))")
echo "$details"
curl -fsSL "$details" -o ../no.xml
url=$(python -c "import xml.etree.ElementTree as E;print(E.parse('../no.xml').findtext('update/downloads/downloadurl'))")
echo "$url"
[[ "$url" == https://* ]]
curl -fsSL "$url" -o ../nb.zip
php cli/joomla.php extension:install --path="$RUNNER_TEMP/nb.zip"
mysql -uroot -proot jtest <<'SQL'
INSERT INTO qa_content (id,title,alias,introtext,`fulltext`,created,modified,images,urls,attribs,metakey,metadesc,metadata,created_by,language)
VALUES (9900,'Language test','lang-test','{bredcshortlinks id 505} <a href="/demo/literal">Keep</a>','',NOW(),NOW(),'{}','{}','{}','','','{}',901,'en-GB');
UPDATE qa_extensions SET enabled=1,params='{"remove_default_prefix":0,"detect_browser":0}' WHERE folder='system' AND element='languagefilter';
UPDATE qa_languages SET published=1 WHERE lang_code IN ('nb-NO','en-GB');
SELECT lang_code,sef FROM qa_languages;
INSERT INTO qa_menu_types (menutype,title,description,client_id) VALUES ('enqa','English','QA',0),('nbqa','Norwegian','QA',0);
UPDATE qa_menu SET rgt=508 WHERE id=1;
INSERT INTO qa_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,lft,rgt,home,language,client_id,img)
SELECT CONCAT(k,'qa'),CONCAT('Home ',k),CONCAT('home-',k),CONCAT('home-',k),'index.php?option=com_content&view=featured','component',1,1,1,extension_id,1,'{}',n,n+1,1,lang,0,''
FROM qa_extensions CROSS JOIN (SELECT 'en' k,500 n,'en-GB' lang UNION SELECT 'nb',502,'nb-NO') t WHERE element='com_content' AND type='component';
INSERT INTO qa_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,lft,rgt,home,language,client_id,img)
SELECT CONCAT(k,'qa'),k,slug,slug,'index.php?option=com_bredcshortlinks&view=go','component',1,1,1,extension_id,1,'{}',n,n+1,0,lang,0,''
FROM qa_extensions CROSS JOIN (SELECT 'en' k,504 n,'en-GB' lang,'link' slug UNION SELECT 'nb',506,'nb-NO','lenke') t WHERE element='com_bredcshortlinks' AND type='component';
SQL
php cli/joomla.php config:set sef=true sef_rewrite=false live_site=http://127.0.0.1:8201/demo
cat > ../router.php <<'PHP'
<?php
$_SERVER["PHP_SELF"] = $_SERVER["SCRIPT_NAME"] = "/demo/index.php";
$_SERVER["SCRIPT_FILENAME"] = getenv("RUNNER_TEMP")."/site/index.php";
if (file_exists(getenv('RUNNER_TEMP').'/refresh-config') && $_SERVER['SERVER_PORT']==8202) {
    opcache_invalidate(getenv('RUNNER_TEMP').'/site/configuration.php',true);
}
require_once getenv("RUNNER_TEMP")."/site/configuration.php";
header("X-Test-Suffix: ".(int)(new JConfig)->sef_suffix);
require $_SERVER["SCRIPT_FILENAME"];
PHP
mkdir -p ../www
ln -s "$PWD" ../www/demo
grep -nE "anguage|Factory::" libraries/src/Language/Text.php | head -30
php -d opcache.enable=0 -d opcache.enable_cli=0 -S 127.0.0.1:8201 -t ../www "$RUNNER_TEMP/router.php" >../site-log 2>&1 &
pid=$!
php -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.file_update_protection=0 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=60 -S 127.0.0.1:8202 -t ../www "$RUNNER_TEMP/router.php" >../cached-log 2>&1 &
cached=$!
trap 'kill "$pid" "$cached"' EXIT
probe() {
  curl --retry 3 --retry-connrefused -sS -D ../probe "http://127.0.0.1:8202/demo/index.php/en/link/migration-test$1" -o ../cached-body
  grep -iE 'HTTP/|^X-Test-Suffix:|^location:' ../probe
}
probe ''
grep -q '302' ../probe
sql 'UPDATE qa_bredcshortlinks_links SET clicks=17 WHERE id=505'
for route in en/link nb/lenke; do
  curl --retry 3 --retry-connrefused -sS -D ../headers "http://127.0.0.1:8201/demo/index.php/$route/migration-test" -o ../body
  grep -iE 'HTTP/|^location:|^X-Test-Suffix:' ../headers
  grep -qi '^location: https://example.org/preserved' ../headers || { tail -10 ../site-log; head -c 250 ../body; exit 1; }
done
test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 19
for client in site admin; do
  php "$GITHUB_WORKSPACE/tests/outbound-rc3.php" "$client"
done
php cli/joomla.php config:set sef_suffix=true
echo 'Cached control before invalidation'
probe '.html'
if grep -qi 'X-Test-Suffix: 0' ../probe; then
  grep -q '404' ../probe
else
  grep -q '302' ../probe
fi
touch "$RUNNER_TEMP/refresh-config"
echo 'Cached control after targeted invalidation'
probe '.html'
grep -qi 'X-Test-Suffix: 1' ../probe
grep -qi '^location: https://example.org/preserved' ../probe
sql 'UPDATE qa_bredcshortlinks_links SET clicks=19 WHERE id=505'
kill -0 "$pid"
echo "Suffix enabled on same server PID $pid"
for client in site admin; do
  php "$GITHUB_WORKSPACE/tests/outbound-rc3.php" "$client" suffix
done
for route in en/link nb/lenke; do
  curl --retry 3 --retry-connrefused -sS -D ../headers "http://127.0.0.1:8201/demo/index.php/$route/migration-test.html" -o ../body
  grep -iE 'HTTP/|^location:|^X-Test-Suffix:' ../headers
  grep -qi '^location: https://example.org/preserved' ../headers || { tail -10 ../site-log; head -c 250 ../body; exit 1; }
done
test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 21

test ! -f "$RUNNER_TEMP/missing-nb"
