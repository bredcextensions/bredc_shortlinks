# Beta 9 package migration rehearsal

[Workflow](../.github/workflows/shortlinks-beta9.yml) · [Passing run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51805926694)

Run only on a disposable Joomla 6.2.2 instance. The distributed beta retains the component update site. The following steps belong to CI only.

1. Verify fresh installation, standalone 0.2.6 and beta 8 upgrades. Snapshot beta 8 files and SQL together before upgrading. Verify child ownership, plugin preferences and retained data.
2. Stage a package registration on a reserved .invalid domain. Joomla retains the old component registration. Only retire the dedicated legacy registration after the package feed is active and ownership checks pass. Keep the previous registration available for rollback.
3. Create an ephemeral 0.3.0 fixture from the beta 9 installer and generate stable-form XML with client site and SHA-256. Serve both on runner loopback only. Check that a disabled site triggers no request. Enable the fixture, discover one update and use Joomla UpdateModel to download and install it. Verify the package manifest, disabled plugin, association and 17 clicks.
4. Restore both snapshots and verify the previous feed, beta 8 version, plugin preference and data. Reinstall beta 9. Install Bokmål, enable language filtering, and test English and Norwegian redirect menus and two click increments.

The fixture is never published. Before stable distribution, verify the actual signed-off archive over HTTPS and the transition from disabled legacy feeds, shared sites and custom feed URLs. Keep opt-outs intact. Production feed changes require separate approval.
