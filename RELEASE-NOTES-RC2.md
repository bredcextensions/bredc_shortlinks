# BREDC Shortlinks 0.3.0-RC2 · 25 December 2026

[Package](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/93dc70d26aeaf1bc3ded2747b45b719301425e9e/dist/pkg_bredcshortlinks-0.3.0-RC2.zip) · [Six passing jobs](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51811181552) · [Staging fixture](https://github.com/bredcextensions/bredc_shortlinks/blob/5a19fe95b2c336e6f3013c7ec73ecb480c9245fb/tests/staging/rc2.xml)

Build `93dc70d26aeaf1bc3ded2747b45b719301425e9e`. SHA-256 `f4c111dbadb8396e84f94b4ac4c72d3731f1369d4ea146a976e29b2eddb1de23`. Compared the downloaded GitHub archive to the build output and all 41 child files and package XML to source. No schema change.

## Editor guide

Open Shortlinks and choose Find article URLs. Expand the warning for a disabled associated link. Review the suggested original destination before using it. In Content, change the link address while keeping its text, replace any plain URL, and convert labelled tags to ordinary links using the desired label. Scan again, save and inspect the rendered article. The preview does not edit content. Blocked, deleted and unknown IDs receive no destination suggestion. Unassociated pasted URLs cannot be mapped by this preview. English and Norwegian strings are included.

## Compatibility and migration

| Joomla | Database | PHP and starting point |
|---|---|---|
| 6.0.0 | MySQL | 8.3 fresh |
| 6.1.0 | MySQL | 8.4 standalone 0.2.6 |
| 6.2.2 | MySQL | 8.5 RC1 |
| 6.2.2 | MariaDB 11.4 | 8.3 fresh, 8.4 standalone 0.2.6, 8.4 RC1 |

All rows passed direct installation, association concurrency checks and reinstall with plugin opt-out. RC1 jobs additionally covered disabled and stable-only update settings, RC update, paired database/files rollback, preserved associations and counters, review benchmark and English/Norwegian subdirectory redirects with and without suffixes. Earlier runs [1](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51810778983) and [2](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51810949729) exposed a stale candidate assertion, a dump connection issue and a suffix 404. Updated the assertion, used TCP for MariaDB and restarted the disposable server between configurations. The same ZIP passed. A running server changing suffixes without restart remains unverified.

## Stable release checklist

1. Keep RC2 on testing. Before promotion repeat the suffix change on a running server and check template overrides and unassociated pasted references. Test blocked and deleted rows separately. Verify Norwegian editor wording visually.
2. Prepare a separate stable version only after approval. Remove testing descriptions, align package, children and asset versions, check the release automation produces a combined ZIP and compare every member and checksum again.
3. Rehearse migration from standalone 0.2.6 and RC2 with a paired files and database backup. Verify the existing component channel can deliver the transition, then ensure exactly one package update site owns future updates. Check disabled site preference, plugin preference, associations, ACL and counters. Roll back both files and database together on failure.
4. Verify stable-only discovery, download URL, SHA-256, reinstall and rollback before publishing. Never register the isolated feed or run test SQL on production. Public release, feed and documentation changes require separate approval.
