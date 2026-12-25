-- CI only. Set @bsl_new_site to the newly registered candidate ID once, in the same connection.
-- Clear the marker after use so replay cannot mistake a retired site for a prior opt-out.
-- Rehearsal step after registering and verifying the new package feed.
-- Substitute the Joomla prefix and the verified package URL for a future stable deployment.
-- Retain the old registration for rollback. Never disable a shared update site.
UPDATE #__update_sites legacy
JOIN #__update_sites_extensions oldmap ON oldmap.update_site_id=legacy.update_site_id
JOIN #__extensions child ON child.extension_id=oldmap.extension_id
JOIN #__extensions pkg ON pkg.extension_id=child.package_id
JOIN #__update_sites_extensions newmap ON newmap.extension_id=pkg.extension_id
JOIN #__update_sites feed ON feed.update_site_id=newmap.update_site_id
LEFT JOIN #__update_sites_extensions other ON other.update_site_id=legacy.update_site_id
    AND other.extension_id<>child.extension_id
LEFT JOIN #__update_sites_extensions othernew ON othernew.update_site_id=feed.update_site_id AND othernew.extension_id<>pkg.extension_id
SET feed.enabled=0
WHERE feed.update_site_id=@bsl_new_site AND child.type='component' AND child.element='com_bredcshortlinks'
  AND pkg.type='package' AND pkg.element='pkg_bredcshortlinks'
  AND feed.location='https://updates.invalid/shortlinks.xml' AND othernew.extension_id IS NULL
  AND (legacy.enabled=0 OR other.extension_id IS NOT NULL OR
       legacy.location<>'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml');

UPDATE #__update_sites legacy
JOIN #__update_sites_extensions oldmap ON oldmap.update_site_id=legacy.update_site_id
JOIN #__extensions child ON child.extension_id=oldmap.extension_id
JOIN #__extensions pkg ON pkg.extension_id=child.package_id
JOIN #__update_sites_extensions newmap ON newmap.extension_id=pkg.extension_id
JOIN #__update_sites feed ON feed.update_site_id=newmap.update_site_id
LEFT JOIN #__update_sites_extensions other ON other.update_site_id=legacy.update_site_id
    AND other.extension_id<>child.extension_id
LEFT JOIN #__update_sites_extensions othernew ON othernew.update_site_id=feed.update_site_id AND othernew.extension_id<>pkg.extension_id
SET legacy.enabled=0
WHERE feed.update_site_id=@bsl_new_site AND child.type='component' AND child.element='com_bredcshortlinks'
  AND pkg.type='package' AND pkg.element='pkg_bredcshortlinks'
  AND feed.location='https://updates.invalid/shortlinks.xml' AND feed.enabled=1
  AND legacy.location='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml'
  AND other.extension_id IS NULL AND othernew.extension_id IS NULL;
SET @bsl_new_site=NULL;
