# BREDC Shortlinks 0.3.0-RC10 • 25 December 2026

[Testing ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/8de4a77b531f11d9a6de331ab132bf425fd6370e/dist/pkg_bredcshortlinks-0.3.0-RC10.zip) from 8de4a77b531f11d9a6de331ab132bf425fd6370e. SHA-256 `dd3c9ce391d1a8b181dd8683dd9788cdc53e6d55feee16017bc11fd7c13e2754`. Remote archive matched the local bytes. Discovery fixture d7bd162c076f44dc2c72c0aa3ec5648dd4b53b07. Tested code bbc60aa2be12f0e2beefd3582000863a17df9860. Changes focus on release verification. Retry logic is part of the isolated test workflow only.

## Verification

[Final six jobs](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51826569261) passed after rerunning one failed MySQL job on a fresh runner. [Three earlier migration checks](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51826569146) passed. Fresh Joomla 6.0.0 MySQL and 6.2.2 MariaDB used PHP 8.3. Standalone 0.2.6 on 6.1.0 MySQL and 6.2.2 MariaDB used PHP 8.4. RC9 on 6.2.2 used MySQL PHP 8.5 and MariaDB PHP 8.4.

On each standalone runner, a private HTTPS mirror returned three consecutive 503 responses. Discovery stopped after three attempts with zero ZIP downloads and zero installer calls. Two 503 responses followed by success yielded one download and one installer call. Only explicit pre-install feed-open failures qualify for retries. First-run and final logs confirmed all three post-migration states on both databases. Dedicated sites fetched the package feed without a repeat offer. Shared sites kept both owners and fetched the component feed without a repeat offer. Disabled sites made no component feed request and kept the package disabled. The exact stable candidate was installed through native discovery on dedicated and shared sites, with the canonical registration restored after mirror discovery for ownership checks. Disabled sites used manual installation.

Four RC9/RC10 stable CLI upgrades preserved counters and associations and showed no repeated offer. The [dry run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51826486340) matched local hashes and rejected 18 invalid variants. Stable ZIP SHA-256 `7a926bc7624d38c4a33ed9d563abf2567b95412407d921e7fecdcbaa6b67ba90`, unchanged since RC8. The 24 review scenarios passed both Joomla group restrictions, expiry, supersession, stale inventory, confirmation, replay and caller/conflict rollbacks. 48 committed rebuilds on disposable sites only.

## Delivery finding

[Initial MySQL job](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51826569261/job/160225417124) logged a Joomla discovery warning, HTTP 503 on the raw XML comparison and then 200 with matching bytes. Discovery recovered. A later native update found one candidate but stopped with COM_INSTALLER_INVALID_EXTENSION_UPDATE. [Joomla 6.2.2 UpdateModel](https://github.com/joomla/joomla-cms/blob/6.2.2/administrator/components/com_installer/src/Model/UpdateModel.php) emits this when download URL data is missing before downloading. The later failure's HTTP cause is unconfirmed. No automatic installation retry occurred. A clean rerun succeeded with identical inputs.

[Operator guide](REBUILD-RC8.md) · [Readiness assessment](STABLE-CHECKLIST-RC10.md)
