# Beta 10 package migration rehearsal

[Workflow](../.github/workflows/shortlinks-beta10.yml) · [Verified run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51807821557)

The distributed beta retains the component update site. The migration SQL and fixture below run only on disposable Joomla 6.2.2 instances.

1. Test fresh installation, upgrade from standalone 0.2.6 and upgrade from beta 9. Snapshot beta 9 files and SQL together before upgrading.
2. Stage a reserved .invalid registration. Only pass the new package site ID to guard10.sql in the same connection for this rehearsal. It clears the marker on consumption. Never resupply an existing ID. The tests replay the script without a marker and verify that the second pass has no effect.

| Legacy setup | Component enabled | Candidate enabled |
| --- | --- | --- |
| Disabled | No | No |
| Shared | Yes | No |
| Custom URL | Yes | No |
| Candidate opted out | Yes | No |
| Dedicated official feed | No | Yes |

3. Serve the temporary 0.3.0 fixture and SHA-256-bearing XML on loopback HTTPS. PHP uses a process-specific trust bundle for the runner certificate. A disabled package site makes no request. After enabling it, verify one update, Joomla download and installation, preserved plugin opt-out, 17 clicks and article association.
4. Restore the paired beta 9 snapshot, verify its original feed, data and plugin state and reinstall beta 10. Benchmark one review in a rolled-back 5,000-article transaction. Exercise the installed field and redirects in both languages with suffixes off and on.

This rehearsal changes the fixture version and feed location. It does not certify a future release ZIP or a public host. Before a stable migration, validate the exact release artifact and hosting endpoint, preserve user preferences before registration and review sites with ambiguous ownership manually.
