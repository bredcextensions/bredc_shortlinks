# BREDC Shortlinks 0.3.0-RC8 • 25 December 2026

[Testing ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/24a0474765753329182a28f791ae919684bc2958/dist/pkg_bredcshortlinks-0.3.0-RC8.zip) from 24a0474765753329182a28f791ae919684bc2958. SHA-256 `b8120fc2dc6247fcf4010967cd2f33afbd1f0ddc954015b8d491787daceee7c1`. GitHub bytes matched the local build. Discovery fixture a54849a24bb123e4eddab268ccf5ae1efe25e836. Tested code cc6eccb3ca1b88cd9af4e65bc42fde78d466ced5.

## Changes

An older browser tab can no longer consume the newest review. Only a matching submission consumes the review. English and Bokmål help explain that opening a new preview replaces the prior one.

## Isolated verification

[Six matrix jobs passed](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51823545220). On the first attempt the standalone MariaDB runner returned four HTTP 503 responses from the pinned raw GitHub ZIP request after local checksum success, before Joomla installation. Rerunning only the failed job succeeded without changes. No evidence ties this to earlier discovery failures.

|Starting point|Joomla / PHP / database|
|---|---|
|Fresh|6.0.0 / 8.3 / MySQL and 6.2.2 / 8.3 / MariaDB|
|Standalone 0.2.6|6.1.0 / 8.4 / MySQL and 6.2.2 / 8.4 / MariaDB|
|RC7|6.2.2 / 8.5 / MySQL and 6.2.2 / 8.4 / MariaDB|

24 sets passed for restricted operator (simulated Joomla user with Shortlinks rights only), expired review, superseded tab, stale inventory, confirmation, replay, caller rollback and conflict rollback. 48 committed protected rebuilds. The two RC7 jobs each discovered RC8 independently three times and upgraded via Joomla.

[Offline rehearsal](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51823425412) matched local hashes for both feeds and the candidate 0.3.0 ZIP. All 18 invalid variants were rejected. Exact stable ZIP SHA-256 `7a926bc7624d38c4a33ed9d563abf2567b95412407d921e7fecdcbaa6b67ba90`. The isolated mirror simulated an interrupted write, identical retry and differing asset refusal. Both feeds used loopback download addresses and delivered identical bytes over HTTPS. Joomla CLI installed those bytes over RC7 and RC8 on MySQL and MariaDB, preserving counters and associations. After redirecting the package registration on each disposable copy to the mirror, Joomla fetched the feed again with no repeat offer in all four cases. Native component-to-package and subsequent update tests used separate loopback fixture builds. Live publishing and production delivery remain untested.

[Operator guide](REBUILD-RC8.md) · [Promotion checklist](STABLE-CHECKLIST-RC8.md)
