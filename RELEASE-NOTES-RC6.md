# BREDC Shortlinks 0.3.0-RC6 · 25 December 2026

[Exact installer](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/721544d741effba4574bad0ccdeb074cb8b3eeaa/dist/pkg_bredcshortlinks-0.3.0-RC6.zip) · [Six final jobs](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51820184398) · [Release dry run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51820080377) · [Rebuild guide](REBUILD-RC6.md) · [Checklist](STABLE-CHECKLIST-RC6.md)

## Decision

RC6 is available for testing. Keep stable publication separate. The new service preserves Shortlinks settings only when an administrator integration explicitly invokes it. The standard Joomla rebuild action is unchanged and can reset preferences. No new web action, scheduled job, background writer or Joomla core change was introduced.

## Builds

Build commit `721544d741effba4574bad0ccdeb074cb8b3eeaa`. The pinned RC6 ZIP matched GitHub byte for byte. The independent verifier checked 44 packaged files. Production-shaped builds matched on repeat and across runners.

| Output | SHA-256 |
|---|---|
| RC6 | `34f2b9a140b02dfa1c7f10250cdac4df20e2a6a333bc0ea0b6829024727315c2` |
| Unpublished stable 0.3.0 candidate | `9051b1a6f993d95011be9a79843cb442deb6a7fead48a198da534a36666e3ede` |
| Proposed package-updates.xml | `5c2d141f27016ac2749e3a43a0c7b74f6f371ecff81945453eddf2a48b12bb2e` |
| Proposed updates.xml | `dacef5d3bf9a30d2892ecc7e8ac4a94f94e23a0682515ac9db0654dbe1579777` |

The replacement workflow runs on testing with contents read permission. It builds both feeds and the combined ZIP twice in temporary directories, checks the intended GitHub URL, versions, types, client identifiers, target range and checksum, rejects seven altered feed cases and checks for a clean checkout. No assets, tags or public feeds are published. The existing 0.2.x publishing workflow remains separate and must be retired or superseded before promotion.

## Verification

| Joomla | Database | PHP and installation path |
|---|---|---|
| 6.0.0 | MySQL | 8.3 fresh |
| 6.1.0 | MySQL | 8.4 from standalone 0.2.6 |
| 6.2.2 | MySQL | 8.5 from RC5 |
| 6.2.2 | MariaDB 11.4 | 8.3 fresh, 8.4 from standalone 0.2.6, 8.4 from RC5 |

Six component and 18 package scenarios each completed two consecutive protected rebuilds. All 48 cycles retained the expected registration data and owner lists. All 24 caller-controlled rollbacks and 24 forced conflict rollbacks passed. The fixtures covered active custom and shared component sites alongside disabled package registrations. An unexpected replacement URL was rejected. A custom-only registration with no matching manifest site must be reviewed manually. The service does not reconstruct unknown history.

Earlier isolated tests caught a protected model accessor, early CLI output interfering with Joomla session startup and incompatible transaction checks. The final service uses Joomla's model factory, database service and savepoints. Only the verified final archive was installed on the demo.

## Discovery findings

All four HTTPS upgrade jobs simulated a 503 on the component feed. Joomla reported zero candidates and a message, leaving the site enabled. Restoration of the same endpoint allowed native discovery and installation of simulated 0.3.0 through the component and 0.3.1 through the package. These runner builds use temporary trusted loopback URLs. The live stable URLs remain untested.

Both external GitHub checks received HTTP 200 and matched the pinned 660-byte feed. Disabled and stable-only policies excluded RC6. Three independent discovery checks per database and both final RC5 to RC6 updates passed. A temporary outage can explain an empty result but no evidence identifies the exact cause of earlier GitHub incidents. Capture the response status, byte count, Joomla messages, enabled state and candidate count on recurrence. Avoid changing stability settings or rebuilding sites to work around a transient fetch failure.
