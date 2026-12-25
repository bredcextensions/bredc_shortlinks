set -euo pipefail
[[ "$PWD" == "$RUNNER_TEMP/site" && "$GITHUB_ACTIONS" == true ]]
legacy=https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml
sql() { mysql -uroot -proot jtest -Nse "$1"; }
id=$(sql "SELECT update_site_id FROM qa_update_sites WHERE location='$legacy'")
new=$(sql "SELECT update_site_id FROM qa_update_sites WHERE location='https://updates.invalid/shortlinks.xml'")
[[ "$id" =~ ^[0-9]+$ && "$new" =~ ^[0-9]+$ ]]
step=$(sed 's/#__/qa_/g' "$GITHUB_WORKSPACE/package/guard10.sql")
for mode in disabled shared custom optout dedicated; do
  expected=1:0
  case $mode in
    disabled) change="UPDATE qa_update_sites SET enabled=0 WHERE update_site_id=$id"; expected=0:0 ;;
    shared) change="INSERT INTO qa_update_sites_extensions SELECT $id,extension_id FROM qa_extensions WHERE element='com_content' AND type='component'" ;;
    custom) change="UPDATE qa_update_sites SET location='https://custom.invalid/feed' WHERE update_site_id=$id" ;;
    optout) change="UPDATE qa_update_sites SET enabled=0 WHERE update_site_id=$new" ;;
    dedicated) change="SET @fixture=1"; expected=0:1 ;;
  esac
  result=$(sql "START TRANSACTION;
$change;
SET @bsl_new_site=$new;
$step
$step
SELECT CONCAT(a.enabled,':',b.enabled) FROM qa_update_sites a JOIN qa_update_sites b ON b.update_site_id=$new WHERE a.update_site_id=$id;
ROLLBACK;")
  echo "$mode $result"
  test "$result" = "$expected"
done
sql "SET @bsl_new_site=$new; $step"
