# BREDC Shortlinks 0.3.0-RC11 • 25 December 2026

[RC11 ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/12d34199f560a520ac6498d8a70ed90e799f7561/dist/pkg_bredcshortlinks-0.3.0-RC11.zip) from 12d34199f560a520ac6498d8a70ed90e799f7561. SHA-256 `51a0e6c695b1813f0ad0b1759be5696c44fcb56a48cfb9bd07bc44a3598f0119`. GitHub and locally built bytes matched. Fixture 9313215d4d751fba38e70be8581a5a65506a39e8. Tested code 3a054f31fccdcb7f743cbeffd2ab177b87667ca2. RC11 adds delivery verification to testing. It does not change Joomla’s production retry behavior.

## Results

[All nine jobs passed on the first run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51828177160). Three independent runners started requests after delays of 0, 20 and 45 seconds. Each retrieved the pinned XML twice (663 bytes) and the archive once (220473 bytes). All nine responses returned HTTP 200 without retries. Each file matched the checkout.

|Starting point|Joomla / PHP / database|
|---|---|
|Fresh|6.0.0 / 8.3 / MySQL and 6.2.2 / 8.3 / MariaDB|
|Standalone 0.2.6|6.1.0 / 8.4 / MySQL and 6.2.2 / 8.4 / MariaDB|
|RC10|6.2.2 / 8.5 / MySQL and 6.2.2 / 8.4 / MariaDB|

On both databases, the HTTPS mirror returned 503 on the update detail request after native discovery found one candidate. Component and package tests reproduced COM_INSTALLER_INVALID_EXTENSION_UPDATE. All four failed attempts stopped before ZIP download. Compared component, package and plugin files, extension records, site mappings and enabled states, test links and applicable article associations stayed identical. Discovery timestamps and update cache were excluded.

Following recovery, fresh discovery and explicit update produced one successful download and installation with no repeat offer. No automatic retry after submission. For the exact ZIP tests the mirror registration was restored to the canonical URL after successful discovery before ownership evaluation. Standalone dedicated, disabled and shared cases passed subsequent checks. Discovery outage controls retained the three-attempt limit. Four RC10/RC11 CLI stable upgrades preserved counters and associations. 24 review scenarios passed, including Manager and Administrator restrictions, expiry, replay and rollback. 48 protected rebuilds ran on disposable sites only.

[Release rehearsal](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51828087283) reproduced stable ZIP SHA-256 `7a926bc7624d38c4a33ed9d563abf2567b95412407d921e7fecdcbaa6b67ba90` and both feed checksums. All 18 invalid feed variants were rejected.

## Operational decision

The RC10 symptom is reproducible with an interrupted detail request. The historical cause remains unconfirmed. If it recurs, verify installed versions, registration ownership and download availability before refreshing discovery. Never blindly repeat an installation. Stop on partial changes or checksum discrepancies. Independent checks establish availability during the test window only.

[Operator guide](REBUILD-RC8.md) · [Promotion checklist](STABLE-CHECKLIST-RC11.md)
