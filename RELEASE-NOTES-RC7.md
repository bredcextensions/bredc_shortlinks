# BREDC Shortlinks 0.3.0-RC7 • 25 December 2026

[Testing installer](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/51ff4cd71882d50c6e95e1b11560b06a3aaba985/dist/pkg_bredcshortlinks-0.3.0-RC7.zip) from 51ff4cd71882d50c6e95e1b11560b06a3aaba985. SHA-256 `a59024fc9d9edaf1f2d3e2b530e3d33fa8454bc6ba45735555473c209d1e4fc0`. GitHub archive bytes matched the local build. Staging feed commit 9e92df0a839ac5b67497fbe299e88ffe7d76ae5e. Tested code dee99fd91e15679214b528b57ad0ce84e334c168.

## Automated verification

[All six jobs passed](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51822021398). The [first run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51821942979) lacked JPATH_COMPONENT in the CLI bootstrap. The correction affected only the test context. The ZIP stayed unchanged.

|Starting point|Joomla / PHP / database|
|---|---|
|Fresh|6.0.0 / 8.3 / MySQL and 6.2.2 / 8.3 / MariaDB|
|Standalone 0.2.6|6.1.0 / 8.4 / MySQL and 6.2.2 / 8.4 / MariaDB|
|RC6|6.2.2 / 8.5 / MySQL and 6.2.2 / 8.4 / MariaDB|

The disposable sites completed 24 sets of preview and stale review checks, controller confirmation and replay checks, caller rollbacks and conflict rollbacks. Each set included two committed rebuilds, 48 in total. The HTTPS fixture exercised migration via the component to simulated 0.3.0 and package to simulated 0.3.1. Both RC6 installations independently discovered the pinned RC7 offer three times and upgraded. Prior intermittent failures remain unexplained.

[Release rehearsal](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51821893537) matched the local results for the combined stable ZIP and both proposed feeds. All 18 invalid variants were rejected. The provisional stable ZIP SHA-256 was `30c7a10704c6cfc64de542de8f7b4e0d9252d77ac36b53b8b5b0129772d99ca5`. No stable files were published. The legacy publisher is retired on testing only. Production delivery of the exact stable asset remains unverified.


See [operator guide](REBUILD-RC7.md) and [promotion checklist](STABLE-CHECKLIST-RC7.md).
