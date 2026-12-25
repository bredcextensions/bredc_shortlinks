#!/bin/bash
set -euo pipefail
[[ "$PWD" == "$RUNNER_TEMP/site" && "$GITHUB_ACTIONS" == true ]]
sql() { mysql -uroot -proot jtest -Nse "$1"; }
owners() {
  sql "SELECT GROUP_CONCAT(e.element ORDER BY e.element) FROM qa_update_sites_extensions x JOIN qa_extensions e USING(extension_id) JOIN qa_update_sites s USING(update_site_id) WHERE e.element IN ('pkg_bredcshortlinks','com_bredcshortlinks') AND s.enabled=1"
}
test "$(owners)" = com_bredcshortlinks
cp -a . ../original
mysqldump -h "${MYSQL_HOST:-localhost}" --column-statistics=0 -uroot -proot --no-tablespaces jtest > ../original.sql
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=127.0.0.1 -addext 'subjectAltName=IP:127.0.0.1' -keyout ../rc10.key -out ../rc10.crt 2>/dev/null
cat /etc/ssl/certs/ca-certificates.crt ../rc10.crt > ../rc10-trust.pem
python -u "$GITHUB_WORKSPACE/tests/stage-rc10.py" > ../rc10-http.log 2>&1 &
pid=$!
trap 'kill "$pid"; cat "$RUNNER_TEMP/rc10-http.log"' EXIT
legacy=https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml
feed=https://127.0.0.1:8785
curl -fsS --retry 4 --retry-connrefused --cacert ../rc10.crt "$feed/component.xml" > /dev/null
native() {
  php -d curl.cainfo="$RUNNER_TEMP/rc10-trust.pem" -d openssl.cafile="$RUNNER_TEMP/rc10-trust.pem" "$GITHUB_WORKSPACE/tests/update-rc10.php" "$1"
}
restore() {
  cd "$RUNNER_TEMP"
  mv site "used-$1"
  cp -a original site
  mysql -uroot -proot jtest < original.sql
  cd site
  test "$(owners)" = com_bredcshortlinks
  test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
  if [[ "$origin" == RC9 ]]; then
    grep -q '0.3.0-RC9' administrator/manifests/packages/pkg_bredcshortlinks.xml
    test "$(sql 'SELECT link_id FROM qa_bredcshortlinks_articles WHERE article_id=9900')" = 505
  else
    grep -q '0.2.6' administrator/components/com_bredcshortlinks/bredcshortlinks.xml
    test "$(sql "SELECT COUNT(*) FROM qa_extensions WHERE element='pkg_bredcshortlinks'")" = 0
  fi
  echo "PASS $origin $1 rollback"
}
origin="$2"
asset=pkg_bredcshortlinks-0.3.0.zip
for channel in package-updates updates; do
  curl -fsS --cacert ../rc10.crt "$feed/stable/$channel.xml" -o ../download.xml
  url=$(python -c 'import xml.etree.ElementTree as E; print(E.parse("../download.xml").findtext("update/downloads/downloadurl"))')
  test "$url" = "$feed/stable/releases/download/v0.3.0/$asset"
  curl -fsS --cacert ../rc10.crt "$url" -o "../$asset"
  cmp "../$asset" "../candidate/$asset"
  echo "7a926bc7624d38c4a33ed9d563abf2567b95412407d921e7fecdcbaa6b67ba90  ../$asset" | sha256sum -c -
done
if [[ "$origin" == standalone ]]; then
  source "$GITHUB_WORKSPACE/tests/retry-rc10.sh"
  run_discovery() { native "$1"; }
  cp ../rc10-web/stable/updates.xml ../expected-feed
  verify_source() { cmp ../expected-feed ../rc10-web/stable/updates.xml; }
  for scenario in dedicated disabled shared; do
    id=$(sql "SELECT update_site_id FROM qa_update_sites WHERE location='$legacy'")
    sql "UPDATE qa_update_sites SET location='$feed/stable/updates.xml',last_check_timestamp=0 WHERE update_site_id=$id"
    expected=pkg_bredcshortlinks
    if [[ "$scenario" == shared ]]; then
      sql "INSERT INTO qa_update_sites_extensions SELECT $id,extension_id FROM qa_extensions WHERE element='com_content' AND type='component'"
      expected=com_bredcshortlinks
    fi
    if [[ "$scenario" == disabled ]]; then
      sql "UPDATE qa_update_sites SET enabled=0 WHERE update_site_id=$id"
      native disabled
      sql "UPDATE qa_update_sites SET location='$legacy' WHERE update_site_id=$id"
      php cli/joomla.php extension:install --path="$RUNNER_TEMP/$asset"
      expected=NULL
    else
      n=$(grep -c 'GET /stable/releases/download/v0.3.0/.*zip HTTP/1.1" 200' ../rc10-http.log)
      : > ../install-count
      if [[ "$scenario" == dedicated ]]; then
        echo 8 > ../remaining-errors
        if discover_external exact; then exit 1; else test "$?" = 75; fi
        test "$(cat ../remaining-errors)" = 5
        test ! -s ../install-count
        test ! -f administrator/manifests/packages/pkg_bredcshortlinks.xml
        test "$(grep -c 'GET /stable/releases/download/v0.3.0/.*zip HTTP/1.1" 200' ../rc10-http.log)" = "$n"
        echo 'PASS sustained outage 3 failures, no download or install'
        echo 2 > ../remaining-errors
      fi
      discover_external exact
      test "$(wc -l < ../install-count)" = 1
      test "$(grep -c 'GET /stable/releases/download/v0.3.0/.*zip HTTP/1.1" 200' ../rc10-http.log)" = "$((n+1))"
      if [[ "$scenario" == dedicated ]]; then
        test "$(cat ../remaining-errors)" = 0
        rm ../remaining-errors
        echo 'PASS transient outage 2 failures then one download and install'
      fi
    fi
    for manifest in administrator/manifests/packages/pkg_bredcshortlinks.xml administrator/components/com_bredcshortlinks/bredcshortlinks.xml plugins/content/bredcshortlinks/bredcshortlinks.xml; do grep -q '<version>0.3.0</version>' "$manifest"; done
    test "$(owners)" = "$expected"
    test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
    if [[ "$scenario" == shared ]]; then
      test "$(sql "SELECT GROUP_CONCAT(e.element ORDER BY e.element) FROM qa_update_sites_extensions x JOIN qa_extensions e USING(extension_id) WHERE x.update_site_id=$id")" = com_bredcshortlinks,com_content
    fi
    sql "UPDATE qa_update_sites SET location='$feed/stable/package-updates.xml',last_check_timestamp=0 WHERE location='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml'; UPDATE qa_update_sites SET location='$feed/stable/updates.xml',last_check_timestamp=0 WHERE location='$legacy'"
    case "$scenario" in
      dedicated) path=package-updates; check=repeat ;;
      shared) path=updates; check=sharedRepeat ;;
      disabled) path=updates; check=disabled ;;
    esac
    before=$(grep -c "GET /stable/$path.xml HTTP/1.1" ../rc10-http.log)
    native "$check"
    after=$(grep -c "GET /stable/$path.xml HTTP/1.1" ../rc10-http.log)
    if [[ "$scenario" == disabled ]]; then test "$after" = "$before"; else test "$after" -gt "$before"; fi
    test "$(owners)" = "$expected"
    echo "PASS post-migration discovery $scenario"
    echo "PASS standalone exact $scenario"
    restore "exact-$scenario"
  done
fi
if [[ "$origin" == RC9 ]]; then
  for start in RC9 RC10; do
    if [[ "$start" == RC10 ]]; then php cli/joomla.php extension:install --path="$1"; fi
    grep -q "0.3.0-$start" administrator/manifests/packages/pkg_bredcshortlinks.xml
    php cli/joomla.php extension:install --path="$RUNNER_TEMP/$asset"
    grep -q '<version>0.3.0</version>' administrator/manifests/packages/pkg_bredcshortlinks.xml
    test "$(owners)" = pkg_bredcshortlinks
    test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
    test "$(sql 'SELECT link_id FROM qa_bredcshortlinks_articles WHERE article_id=9900')" = 505
    sql "UPDATE qa_update_sites SET location='$feed/stable/package-updates.xml',last_check_timestamp=0 WHERE location='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml'"
    test "$(sql "SELECT COUNT(*) FROM qa_update_sites WHERE location='$feed/stable/package-updates.xml'")" = 1
    count=$(grep -c 'GET /stable/package-updates.xml HTTP/1.1" 200' ../rc10-http.log)
    native repeat
    test "$(grep -c 'GET /stable/package-updates.xml HTTP/1.1" 200' ../rc10-http.log)" -gt "$count"
    echo "PASS exact $start to stable"
    restore "stable-$start"
  done
fi
for mode in dedicated disabled shared custom optout conflict duplicate; do
  echo "Testing $origin $mode"
  sql "UPDATE qa_update_sites SET location='$feed/component.xml' WHERE location='$legacy'"
  id=$(sql "SELECT update_site_id FROM qa_update_sites WHERE location='$feed/component.xml'")
  expected=pkg_bredcshortlinks
  case "$mode" in
    conflict|duplicate)
      if [[ "$mode" == conflict ]]; then
        sql "INSERT INTO qa_update_sites(name,type,location,enabled) VALUES('other site','extension','$feed/package.xml',1); INSERT INTO qa_update_sites_extensions SELECT LAST_INSERT_ID(),extension_id FROM qa_extensions WHERE element='com_content' AND type='component'"
      else
        sql "INSERT INTO qa_update_sites(name,type,location,enabled) VALUES('duplicate','extension','$feed/component.xml',1); INSERT INTO qa_update_sites_extensions SELECT LAST_INSERT_ID(),extension_id FROM qa_extensions WHERE element='com_bredcshortlinks' AND type='component'"
      fi
      signature() {
        sql "SELECT s.update_site_id,s.location,s.enabled,x.extension_id FROM qa_update_sites s JOIN qa_update_sites_extensions x USING(update_site_id) WHERE s.location LIKE '$feed/%' ORDER BY 1,4"
      }
      before=$(signature)
      php cli/joomla.php extension:install --path="$RUNNER_TEMP/rc10-web/pkg_bredcshortlinks-0.3.0.zip" >../refused.log 2>&1 || true
      cat ../refused.log
      test "$before" = "$(signature)"
      if [[ "$origin" == standalone ]]; then
        grep -q '0.2.6' administrator/components/com_bredcshortlinks/bredcshortlinks.xml
        test ! -e administrator/manifests/packages/pkg_bredcshortlinks.xml
      else
        grep -q '0.3.0-RC9' administrator/components/com_bredcshortlinks/bredcshortlinks.xml
        grep -q '0.3.0-RC9' administrator/manifests/packages/pkg_bredcshortlinks.xml
      fi
      echo "PASS $mode blocked without changing ownership or installed version"
      restore "$mode"
      continue ;;
    disabled) sql "UPDATE qa_update_sites SET enabled=0 WHERE update_site_id=$id"; expected=NULL ;;
    shared) sql "INSERT INTO qa_update_sites_extensions SELECT $id,extension_id FROM qa_extensions WHERE element='com_content' AND type='component'"; expected=com_bredcshortlinks ;;
    custom) sql "UPDATE qa_update_sites SET location='https://custom.invalid/feed' WHERE update_site_id=$id"; expected=com_bredcshortlinks ;;
    optout) if [[ "$origin" == standalone ]]; then restore "$mode"; continue; fi
      sql "INSERT INTO qa_update_sites(name,type,location,enabled) VALUES('disabled package','extension','$feed/package.xml',0); INSERT INTO qa_update_sites_extensions SELECT LAST_INSERT_ID(),extension_id FROM qa_extensions WHERE element='pkg_bredcshortlinks'"; expected=com_bredcshortlinks ;;
  esac
  if [[ "$mode" == dedicated ]]; then
    touch ../simulate-unavailable
    native unavailable
    rm ../simulate-unavailable
    grep -q 'GET /component.xml HTTP/1.1" 503' ../rc10-http.log
    native bridge
  else
    php cli/joomla.php extension:install --path="$RUNNER_TEMP/rc10-web/pkg_bredcshortlinks-0.3.0.zip"
  fi
  for pass in upgrade reinstall; do
    if [[ "$pass" == reinstall ]]; then
      php cli/joomla.php extension:install --path="$RUNNER_TEMP/rc10-web/pkg_bredcshortlinks-0.3.0.zip"
    fi
    grep -q '<version>0.3.0</version>' administrator/manifests/packages/pkg_bredcshortlinks.xml
    echo "$pass owners $(owners) expected $expected"
    test "$(owners)" = "$expected"
    test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
    if [[ "$origin" == RC9 ]]; then test "$(sql 'SELECT link_id FROM qa_bredcshortlinks_articles WHERE article_id=9900')" = 505; fi
    if [[ "$mode" == shared ]]; then test "$(sql "SELECT COUNT(*) FROM qa_update_sites_extensions WHERE update_site_id=$id")" = 2; fi
    if [[ "$mode" == custom ]]; then test "$(sql "SELECT location FROM qa_update_sites WHERE update_site_id=$id")" = https://custom.invalid/feed; fi
  done
  if [[ "$mode" == dedicated ]]; then
    native next
    grep -q '<version>0.3.1</version>' administrator/manifests/packages/pkg_bredcshortlinks.xml
    test "$(owners)" = pkg_bredcshortlinks
    sql "UPDATE qa_update_sites SET enabled=0 WHERE location='$feed/package.xml'"
    php cli/joomla.php extension:install --path="$RUNNER_TEMP/rc10-web/pkg_bredcshortlinks-0.3.1.zip"
    test "$(owners)" = NULL
    echo 'PASS package opt-out after migration'
    test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
  fi
  priorOwners=$(owners)
  echo "BEFORE rebuild $mode $priorOwners"
  sql "SELECT update_site_id FROM qa_update_sites WHERE location='$feed/package.xml'" > ../old-id
  php "$GITHUB_WORKSPACE/tests/rebuild-rc10.php"
  echo "AFTER protected rebuild $mode $(owners)"
  test "$(owners)" = "$priorOwners"
  sql "SELECT update_site_id,enabled FROM qa_update_sites WHERE location='$feed/package.xml'"
  test "$(sql "SELECT COUNT(*) FROM qa_update_sites WHERE location='$feed/package.xml'")" = 1
  restore "$mode"
done
