# BREDC Shortlinks for Joomla

Publish short URLs on your Joomla domain. Members manage their own links and administrators can review links across the site.

**Testing branch · 0.4.0-RC2** — [Combined test installer](dist/pkg_bredcshortlinks-0.4.0-RC2.zip) · [RC2 installation, changes and test instructions](RELEASE-NOTES-0.4.0-RC2.md)

For production use the [stable 0.3.1 release](https://github.com/bredcextensions/bredc_shortlinks/releases/tag/v0.3.1) and its package ZIP. [User guide](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks) · [Report an issue](https://github.com/bredcextensions/bredc_shortlinks/issues)

## Building the test package

From the repository root, use a new output path for each build.

```sh
python3 package/build.py /tmp/shortlinks-RC2.zip
python3 package/verify.py /tmp/shortlinks-RC2.zip
sha256sum -c tests/beta040.sha256
cmp /tmp/shortlinks-RC2.zip dist/pkg_bredcshortlinks-0.4.0-RC2.zip
```

The [0.4 workflow](.github/workflows/beta040.yml) exercises the current installer on disposable Joomla sites. Archived 0.3.0 RC5–RC11 workflows check out their own source revisions and run when their individual workflow file changes. Never use a historical release procedure to publish this candidate.

## Licence

Copyright © 2026 [BREDC](https://bredc.com).

BREDC Shortlinks is free software licensed under the **[GNU General Public License, version 2](LICENSE) or, at your option, any later version** (`GPL-2.0-or-later`). This applies to BREDC’s original code and documentation in this repository. The software is provided without warranty.

The Joomla package includes the [licence notice](src/admin/NOTICE.txt) and [full GPL text](src/admin/COPYING.txt). Both files are installed in `administrator/components/com_bredcshortlinks/`.

The bundled [qrcode-generator](src/media/qrcode.js) library by Kazuhiko Arase retains its [MIT licence](src/media/LICENSE.txt).

