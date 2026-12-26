# BREDC Shortlinks for Joomla

[Download 0.4.0](https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.4.0/pkg_bredcshortlinks-0.4.0.zip) · [Release notes](release/0.4.0.md) · [User guide](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks)

Create, schedule and manage short URLs on your Joomla domain. This stable release adds an editor button, recoverable trash, filtered CSV exports and printable QR codes.

## What changed

- In CodeMirror and TinyMCE, select plain text and insert an attached shortlink as a labelled tag or a URL. Preview replacements and undo them before saving.
- Add a title, private note and optional start and end dates. Administrators can restrict domains, reserve aliases and configure creation limits.
- Filter links, review daily and lifetime clicks, export permitted rows and undo recent bulk status changes.
- Move links to Trash without releasing their aliases. Restored links stay disabled until reviewed. Previously erased data cannot be recovered.
- Download PNG or printable SVG QR codes in three sizes. Keyboard focus and screen-reader labels identify individual links.
- Opt in to dashboard expiry notices and scheduled statistics maintenance. Both are off by default.

## Installation and upgrade

Use **pkg_bredcshortlinks-0.4.0.zip** on Joomla 6 with PHP 8.3 or later and MySQL or MariaDB. Back up your files and database together. Install the combined ZIP over your existing version without uninstalling it. Check the content, editor button and task plugin preferences after upgrading. The package update site is the normal update source.

[User guide](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks) · [Report an issue](https://github.com/bredcextensions/bredc_shortlinks/issues)

SHA-256 `1600bbec86394740d828e9ac7792aa017d10a89818c14c38e8b358c815e3d72a`

## Quick start

1. Create a public **Shortlink Redirect** menu item with an alias such as `link`. Create a separate **My Shortlinks** menu item for members.
2. Grant trusted users Create and Edit Own in component permissions. Keep Delete restricted. Article editing requires separate Joomla permissions.
3. Create a shortlink and test the redirect while signed out. Exclude redirect paths from page and CDN caching.
4. In the article Shortlinks tab, attach the link, save and reopen. In CodeMirror choose BREDC Shortlinks. In TinyMCE choose CMS Content → BREDC Shortlinks.

## Build and verify

```sh
python3 package/build.py /tmp/shortlinks-0.4.0.zip
python3 package/verify.py /tmp/shortlinks-0.4.0.zip
sha256sum -c tests/beta040.sha256
cmp /tmp/shortlinks-0.4.0.zip dist/pkg_bredcshortlinks-0.4.0.zip
```

## Licence

Copyright © 2026 [BREDC](https://bredc.com).

BREDC Shortlinks is free software licensed under the **[GNU General Public License, version 2](LICENSE) or, at your option, any later version** (`GPL-2.0-or-later`). This applies to BREDC’s original code and documentation in this repository. The software is provided without warranty.

The Joomla package includes the [licence notice](src/admin/NOTICE.txt) and [full GPL text](src/admin/COPYING.txt). Both files are installed in `administrator/components/com_bredcshortlinks/`.

The bundled [qrcode-generator](src/media/qrcode.js) library by Kazuhiko Arase retains its [MIT licence](src/media/LICENSE.txt).

