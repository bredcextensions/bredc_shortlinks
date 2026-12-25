# BREDC Shortlinks 0.3.0-RC3 · 25 December 2026

[Exact testing ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/73e8945f28dc785a3b01ad34ba725924543ecfb1/dist/pkg_bredcshortlinks-0.3.0-RC3.zip) · [Six-job baseline](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51813239546) · [Warm cache comparison](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51813446393)

Build `73e8945f28dc785a3b01ad34ba725924543ecfb1`. SHA-256 `9c162aec9940f27e6fed66e92e6ddd1cddeb4a85556efa28a1712ba1e24770a7`. The GitHub ZIP matched the build byte for byte. Matched 41 child files and package XML to source. No database schema change.

## Editor behavior

Find article URLs now separates references without a saved association from unavailable linked IDs. A pasted local route or a tag may still work. Verify the destination before publishing. The warning does not infer ownership or invent a replacement. Use the existing manual repair preview for associated disabled links. Blocked and deleted links receive no repair suggestion. Detection uses Joomla route samples and cannot identify every external rewrite or alias.

## Compatibility evidence

- PHP 8.3 fresh on Joomla 6.0.0 MySQL and 6.2.2 MariaDB 11.4. PHP 8.4 standalone 0.2.6 upgrade on 6.1.0 MySQL and 6.2.2 MariaDB. RC2 upgrade on Joomla 6.2.2 with PHP 8.5 MySQL and PHP 8.4 MariaDB.
- RC2 jobs covered isolated update discovery with disabled, stable-only and RC settings, plugin opt-out, counters, associations, paired rollback, reinstall, language routes and suffixes. Each blocked/deleted case uses a newly loaded field. The CLI fixture aligns the language used by Joomla Text and the application before rendering.
- Tested custom field wrappers via Joomla FileLayout under Cassiopeia and Atum in disposable installations. These preserve the field markup. Arbitrary third-party overrides that remove or rename controls remain outside coverage.
- Reviewed Norwegian warnings visually at 375 and 960 px in a Chrome fixture using the actual scanner and translation strings. Both English and Norwegian passed overflow and reference checks. Confirmed Norwegian in installed administrator field output separately. No live language change.
- With OPcache off, one running process handled English and Norwegian redirects before and after enabling suffixes. In the PHP 8.4 warm-cache control, the running process still read suffix=0 and returned 404 for the new .html path. Targeted invalidation of the disposable configuration entry yielded suffix=1 and 302 on the same process. This reproduces a cache cause without establishing the original runner's precise settings. Check effective configuration and cache revalidation after changing SEF settings. No demo server settings were changed.

## Stable migration decision

**Hold publication.** The [first rehearsal](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51812409223) left both feeds active after Joomla installed a package with its own registration. A disposable stable-version ZIP with a non-resolving .invalid endpoint and a separate guarded migration produced one package owner after upgrade and reinstall. Tested standalone and RC2 origins, disabled/shared/custom/opt-out/dedicated policies, replay and paired rollback. This migration is test-only. RC3 retains the component channel.

Before release implement automatic, idempotent registration for a verified production endpoint. Preserve opt-outs and custom/shared registrations. Test discovery from the standalone component through the actual Joomla updater, then verify a subsequent package update and rollback. The standalone rehearsal used local installation. The external RC updater test started with an existing package. Do not use fixture SQL or staging URLs on a live site.

All six final jobs passed. Two jobs required reruns after download failures. The package was unchanged.
