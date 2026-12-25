# BREDC Shortlinks 0.3.0-RC5 · 25 December 2026

[RC5 ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/d757cfe67a10f66f2647dcc0ec3f3d2848994d2e/dist/pkg_bredcshortlinks-0.3.0-RC5.zip) · [Final regression run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51818216976) · [Operator guide](ARTICLE-EDITOR-RC5.md) · [Stable checklist](STABLE-CHECKLIST-RC5.md)

RC5 adds a deterministic build and independent archive verifier, disposable HTTPS staging and update-site rebuild tests. The RC5 installer retains the existing component channel. No new runtime editor or Joomla core behavior is claimed.

## Archive evidence

- Source `d757cfe67a10f66f2647dcc0ec3f3d2848994d2e`. RC5 SHA-256 `409b225135b6b8a6fcb3017063fb454ac0aac7bfe726a3ffb39c95212119a542`. Downloaded GitHub bytes matched locally. Each runner rebuilt RC5 and compared the ZIP.
- The offline 0.3.0 candidate SHA-256 was `58643b1af238758c78b14286bf547247a2a8a2e4ad641bb6404d52b97eb8f973`. Two builds matched. The verifier checked the 43-file inventory, ZIP integrity, child filenames, versions, feed placement and payloads. Local negative checks rejected a missing script, changed version and modified script.
- No stable archive was published. The existing production publisher is for 0.2.x. The new builder generates candidates without publishing them.

## Six passing jobs

| Joomla | Database | PHP and origin |
|---|---|---|
| 6.0.0 | MySQL | 8.3 fresh |
| 6.1.0 | MySQL | 8.4 standalone 0.2.6 |
| 6.2.2 | MySQL | 8.5 RC4 |
| 6.2.2 | MariaDB 11.4 | 8.3 fresh, 8.4 standalone 0.2.6, 8.4 RC4 |

All four upgrade jobs discovered the combined 0.3.0 package via the component feed and simulated 0.3.1 via the package feed. Both feeds and ZIPs used HTTPS on runner loopback with a temporary trusted certificate. Staged archives substitute local URLs. Tests covered upgrade, reinstall, collision refusal, opt-outs, custom/shared sites, associations, counters and paired rollback. RC4 jobs also tested the pinned GitHub RC feed, plugin preference, routing, language and override fixtures. An [earlier job](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51818020570) found no RC candidate on MySQL. The cause remains unconfirmed. The final workflow compared external feed bytes before discovery and passed on both databases with unchanged RC5 bytes.

## Rebuild finding

All 24 isolated native rebuilds re-enabled the dedicated manifest site. Six used RC5 component registrations and 18 used simulated stable package registrations. Joomla also replaced the previous custom/shared arrangement with the manifest registration. All 24 explicit opt-out recoveries succeeded through Joomla's update-site model after checking URL, sole ownership and extension identity. This separate test step does not run automatically on customer sites. Paired rollback restored each original upgrade fixture. Automatic preservation of custom and shared mappings across a core rebuild remains unresolved.

**Release recommendation:** hold publication pending acceptance of a rebuild recovery procedure or a tested preservation mechanism, review of the 0.2.x publisher replacement and verification at the intended distribution URLs.
