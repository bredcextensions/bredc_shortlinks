# BREDC Shortlinks 0.3.0-RC9 • 25 December 2026

[Testing ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/e11ea1c8be42657cf3bf8ae2aedcbabe46af8628/dist/pkg_bredcshortlinks-0.3.0-RC9.zip) from e11ea1c8be42657cf3bf8ae2aedcbabe46af8628. SHA-256 `b11ab1386e5874f75f1b15cddb7359f32bf7ec8e75b42c9bc23a87dcad4eb212`. GitHub bytes matched the local archive. Fixture 88640477c091cb0e08850d7da0676fb5f4576676. Tested code 6d0091fcc49e1cf6c3595b37fd7bd85f4146bc24. RC9 advances migration and permissions verification. The stable build remained byte-identical to the RC8 rehearsal.

## Automated verification

[Final matrix](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51825302851) passed all six jobs. Fresh Joomla 6.0.0 MySQL and 6.2.2 MariaDB used PHP 8.3. Standalone 0.2.6 on 6.1.0 MySQL and 6.2.2 MariaDB used PHP 8.4. RC8 on 6.2.2 used MySQL PHP 8.5 and MariaDB PHP 8.4. The [three older migration jobs](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51825302887) also passed.

On each standalone runner Joomla’s Update model discovered and installed the exact stable candidate through private HTTPS for dedicated and shared registrations. Discovery used the mirror URL. Between discovery and installation the test restored the canonical legacy registration in the disposable database so the unmodified installer evaluated real ownership. The dedicated registration moved to the package. The shared registration retained both owners with the package feed disabled. Disabled discovery offered nothing. A manual CLI upgrade kept the opt-out. All three scenarios preserved the 17-click fixture and all three manifests reported 0.3.0. Each scenario was rolled back using paired files and database copies.

Four explicit RC8/RC9 stable upgrades preserved counters and associations, with no repeat offer on fresh discovery. [Offline rehearsal](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51824972778) passed reproducibility and 18 invalid variants. Stable ZIP SHA-256 `7a926bc7624d38c4a33ed9d563abf2567b95412407d921e7fecdcbaa6b67ba90`. No stable production delivery or publication.

24 disposable scenarios assigned temporary non-login fixture users to the actual Joomla Manager and Administrator groups. Both groups were refused preview and action in all cases. These were controller checks using real Joomla ACL, without interactive login. Expiry, superseded review, stale inventory, confirmation, replay and caller/conflict rollbacks passed. 48 committed protected rebuilds.

## Download evidence

The [initial matrix](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51825066766) saw JLIB_UPDATER_ERROR_OPEN_UPDATE_SITE on a MariaDB RC8 discovery probe after a successful raw feed download. Cause unknown. Testing workflow only: five bounded raw download attempts with HTTP status, size and time. Three discovery attempts maximum for explicit pre-install feed-open warnings only, with a fresh comparison to pinned XML before retry. No installation retries. Final run needed no retries and included six independent RC9 probe successes. The new retry path still needs deterministic fault simulation.

[Operator guide](REBUILD-RC8.md) · [Promotion checklist](STABLE-CHECKLIST-RC9.md)
