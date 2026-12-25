# BREDC Shortlinks 0.3.0-RC4 · 25 December 2026

[Testing package](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/2d57c3672368700e11f0b671e0582d7da368bde7/dist/pkg_bredcshortlinks-0.3.0-RC4.zip) · [Migration tests](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51815930617)

Build `2d57c3672368700e11f0b671e0582d7da368bde7`. SHA-256 `54aa448e99dbd54d62a492d0d9e8200f4c2a004182e449e7da1ba20adc23ea49`. The GitHub download matched the build exactly. Compared 41 child files, package manifest and package installer script against the pinned source.

## Update ownership

The package script handles migration when a numeric stable version explicitly declares the expected package endpoint. RC4 itself retains the component feed. No production registration or publishing step is included. The proposed URL ending in main/package-updates.xml is reserved in code and has not been published.

- Ordinary dedicated registration transfers to the package. Reinstall keeps one enabled owner.
- A disabled component feed remains disabled. A package opt-out survives reinstall. An existing disabled package feed does not take ownership from an active component.
- Custom and shared component sites stay intact. The package feed remains disabled in those cases.
- Duplicate legacy records or a target endpoint belonging to another extension stop installation before child upgrades. Review site ownership before proceeding.
- The migration transaction covers the registration changes only. Recovery from an interrupted Joomla installation requires a matching file and database snapshot.

## Test method

The runner creates disposable stable-version archives and loopback feeds using tests/stage-rc4.py. It changes the version, endpoints and manifest registrations in runner copies. The component feed offers a combined package. Joomla discovers and installs simulated 0.3.0, then finds simulated 0.3.1 through the package registration. No test stable ZIP or stable feed is published. The legacy SQL guard remains a separate RC updater regression fixture. The two-step stable rehearsal does not invoke it.

## Results

All six jobs passed on the final ZIP. Fresh installations used PHP 8.3 on Joomla 6.0.0 MySQL and 6.2.2 MariaDB 11.4. Standalone 0.2.6 used PHP 8.4 on 6.1.0 MySQL and 6.2.2 MariaDB. RC3 used Joomla 6.2.2 on PHP 8.5 MySQL and PHP 8.4 MariaDB. Both upgrade origins passed native discovery, package follow-up, package opt-out, reinstall and paired rollback. Verified click retention and existing associations. The RC3 starting point additionally covered an existing disabled package site. The standalone starting point has no such site.

The first RC3/MariaDB run returned COM_INSTALLER_INVALID_EXTENSION_UPDATE during the separate external RC check. A rerun passed unchanged. The cause is unconfirmed. Two intermediate commits with a new ZIP but old workflow pins failed verification before the final workflow commit aligned them. Use the linked final run. The installer and public feed were not changed in response to the transient failure.

## Before stable publication

Confirm the final HTTPS package feed and prepare both manifests and feeds together. The stable package must declare the exact package URL, remove the legacy child registration and include this script. Keep the old component URL available for standalone migration. Check the release automation builds both child archives, serves a combined package from the component update entry, and preserves the package feed for follow-up updates. Rehearse the actual stable artifact with HTTPS and confirm opt-outs after rebuilding Joomla update sites. Obtain separate publication approval.
