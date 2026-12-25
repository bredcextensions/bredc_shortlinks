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
python "$GITHUB_WORKSPACE/package/stage-package-feed.py" "$1" ../stage.zip https://updates.invalid/shortlinks.xml
python - <<'PY'
import zipfile,io
def stable(path):
    out=io.BytesIO()
    with zipfile.ZipFile(path) as z, zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as target:
        for name in z.namelist():
            data=z.read(name)
            if name.endswith('.zip'): data=stable(io.BytesIO(data))
            elif name.endswith('.xml'): data=data.replace(b'0.3.0-RC3',b'0.3.0')
            target.writestr(name.replace('-RC3',''),data)
    return out.getvalue()
open('../rehearsal.zip','xb').write(stable('../stage.zip'))
PY
for pass in upgrade reinstall; do
  php cli/joomla.php extension:install --path="$RUNNER_TEMP/rehearsal.zip"
  echo "$pass before guard $(owners)"
  if [[ "$pass" == upgrade ]]; then
    bash "$GITHUB_WORKSPACE/tests/migration10.sh"
  fi
  echo "$pass owners $(owners)"
  test "$(owners)" = pkg_bredcshortlinks
  test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
  if [[ "$2" == RC2 ]]; then test "$(sql 'SELECT link_id FROM qa_bredcshortlinks_articles WHERE article_id=9900')" = 505; fi
  grep -q '<version>0.3.0</version>' administrator/manifests/packages/pkg_bredcshortlinks.xml
done
cd ..
mv site rehearsal
mv original site
mysql -uroot -proot jtest < original.sql
cd site
test "$(owners)" = com_bredcshortlinks
test "$(sql 'SELECT clicks FROM qa_bredcshortlinks_links WHERE id=505')" = 17
if [[ "$2" == RC2 ]]; then grep -q '0.3.0-RC2' administrator/manifests/packages/pkg_bredcshortlinks.xml; else grep -q '0.2.6' administrator/components/com_bredcshortlinks/bredcshortlinks.xml; fi
echo "PASS $2 ownership rollback"
