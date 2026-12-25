# Package feed rehearsal

[The workflow](../.github/workflows/shortlinks-beta8.yml) runs in disposable Joomla 6.2.2 and MySQL jobs. The demo installer retains the legacy component feed.

1. Snapshot the isolated beta 7 directory and database together. Upgrade and verify child ownership, existing data and plugin state.
2. stage-package-feed.py produces a separate candidate ZIP with a package registration and empty component update definition. Prereleases accept only HTTPS hosts under .invalid. Joomla retained the component registration even after its manifest changed.
3. retire-legacy-feed.sql disables only the dedicated legacy URL after checking package ownership, enabled candidate registration and absence of other owners. It retains the old record. The script is never included in the installer.
4. Verify one enabled package site and zero enabled component sites. Restore both snapshots on the disposable runner. Check beta 7, previous feed, association, click count and plugin preference. Reinstall beta 8.

Before release, use a reviewed stable package, approved HTTPS endpoint and prepare-feed.py. Verify asset naming, compatibility, digest, disabled preferences and a full Joomla download and upgrade round trip before retiring the component registration. The .invalid rehearsal proves registration only. The current public component workflow needs a separate package release path.
