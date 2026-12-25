# BREDC Shortlinks for Joomla

Create short URLs on your own Joomla domain. Members can manage their links from the frontend, while administrators can review and block links across the site.

**[Download the Joomla installer for v0.2.6](https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.2.6/com_bredcshortlinks-0.2.6.zip)** · [Release notes](https://github.com/bredcextensions/bredc_shortlinks/releases/latest) · [Report an issue](https://github.com/bredcextensions/bredc_shortlinks/issues)

| Example | URL |
| --- | --- |
| Address printed on a flyer | `https://example.org/link/guide` |
| Destination stored in Joomla | `https://example.org/resources/joomla-maintenance?utm_source=flyer` |

If the guide moves, edit the destination in Joomla. The printed address and its QR code keep working as long as you keep the same domain, menu path and alias.

## Testing branch · 0.3.0-RC1

[Combined RC1 installer](dist/pkg_bredcshortlinks-0.3.0-RC1.zip) · [Release notes](RELEASE-NOTES-RC1.md) · [Article editor documentation](ARTICLE-EDITOR.md) · [Upgrade verification](package/MIGRATION.md)

Use the combined package on a test site to try article integration in CodeMirror and TinyMCE. The stable installer above provides the 0.2.6 component. The RC1 package includes the updated component and content plugin.

## Stable 0.2.6 quick start

BREDC Shortlinks 0.2.6 supports Joomla 6 with MySQL or MariaDB. The component includes English and Norwegian Bokmål.

1. Upload the installer ZIP under **System → Install → Extensions**. Use the release asset named `com_bredcshortlinks-0.2.6.zip`.
2. Under **Components → BREDC Shortlinks → Options → Permissions**, grant **Create** and **Edit Own** to a trusted group. Grant **Delete** separately if needed.
3. Publish a public **Shortlink redirect** menu item with alias `link` and hide it from navigation. Publish **My Shortlinks** for the authorised group.
4. Sign in on the frontend, create a link and test the copied URL in a private window.

> [!IMPORTANT]
> Limit creation to trusted users. Version 0.2.6 allows external destinations and does not yet include creation limits or full redirect-loop prevention.

## User documentation

The [BREDC Shortlinks user guide](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks) is maintained on docs.bredc.com.

| Task | Instructions |
| --- | --- |
| Install and configure | [Installation](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#install-the-component) · [Permissions](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#configure-permissions) · [Menu items and SEF URLs](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#set-up-the-two-menu-items) |
| Manage short URLs | [Create and test a link](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#create-and-test-your-first-link) · [Copy, edit and download QR codes](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#manage-links-on-the-frontend) |
| Administer the site | [Moderation](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#administer-and-moderate-links) · [Click counts and privacy](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#understand-click-counts-and-privacy) |
| Maintain the extension | [Upgrades and uninstalling](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#upgrade-or-uninstall) · [Troubleshooting](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#troubleshooting) |

## Screenshots

### Frontend · My Shortlinks

Members can create a short URL, copy it, download a QR code and manage their own links. The available actions depend on Joomla permissions.

![My Shortlinks on JoomlaDemo.xyz with the creation form, click count, Copy link, QR code, Edit and Disable controls](docs/screenshots/frontend.jpg)

### Backend · All short links

Administrators can search across owners and block or delete links. This example shows the same link filtered by destination in Joomla Administrator’s dark theme.

![All short links on JoomlaDemo.xyz showing a filtered result with its owner, UTC timestamp, clicks and administrator actions](docs/screenshots/backend.jpg)

## Upgrade or uninstall

Sites running 0.2.5 or earlier need a one-time manual upgrade to 0.2.6 to register the Joomla update site. See the [upgrade and removal instructions](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#upgrade-or-uninstall) before changing an existing installation.

## Licence

Copyright © 2026 [BREDC](https://bredc.com).

BREDC Shortlinks is free software licensed under the **[GNU General Public License, version 2](LICENSE) or, at your option, any later version** (`GPL-2.0-or-later`). This applies to BREDC’s original code and documentation in this repository. The software is provided without warranty.

The Joomla package includes the [licence notice](src/admin/NOTICE.txt) and [full GPL text](src/admin/COPYING.txt). Both files are installed in `administrator/components/com_bredcshortlinks/`.

The bundled [qrcode-generator](src/media/qrcode.js) library by Kazuhiko Arase retains its [MIT licence](src/media/LICENSE.txt).

## Developer guide

| Path | Purpose |
| --- | --- |
| [src/bredcshortlinks.xml](src/bredcshortlinks.xml) | Joomla manifest and package contents |
| [src/script.php](src/script.php) | Installation and upgrade checks |
| [src/admin](src/admin) | Access rules, configuration, database schema, shared storage and dashboard logic |
| [src/site](src/site) | Public routing, frontend controller and link layouts |
| [src/media](src/media) | Dashboard styles, clipboard controls and QR generation |
| [tests](tests) | Validation, storage, QR and browser checks |
| [dist](dist) | Versioned Joomla installer ZIPs |

### Run the tests

Run from the repository root with PHP 8.3 or later, the PHP SQLite3 extension for the storage tests, Node.js and npm. The dashboard tests also require Python 3, Playwright and Chromium.

```sh
php -d zend.assertions=1 tests/check.php
php -d zend.assertions=1 tests/store.php
npm install --no-save --no-package-lock jsqr
node tests/qr.cjs
python -m pip install playwright
python -m playwright install chromium
python tests/dashboard.py
```

The browser tests render local fixtures in English and Norwegian Bokmål. Before deployment, also test a Joomla installation with two separate members. Verify that each member sees only their own links and that an administrator can block and unblock a temporary link.

### Build the installer

From the repository root, run the following command with the `zip` utility installed. Use a fresh output filename to avoid including stale entries from an older archive.

```sh
(cd src && zip -r ../com_bredcshortlinks-local.zip .)
```

The archive must contain `bredcshortlinks.xml` at its root. Install the ZIP on a test site before distributing it.

### Publish a stable component update

This procedure is for the 0.2.x component channel only. Do not publish RC1 using this workflow.

1. Bump the component manifest version, retain the update server, and commit the corresponding `dist/com_bredcshortlinks-X.Y.Z.zip` and documentation to main.
2. Publish a stable GitHub release tagged `vX.Y.Z` on that commit and mark it Latest.
3. The [release workflow](.github/workflows/joomla.yml) checks the tagged ZIP and manifest, attaches the versioned ZIP, downloads it and verifies its bytes. Only the latest release can advance [updates.xml](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml). The workflow needs Contents write access to attach assets and update the feed on main.
4. Verify the workflow result, feed and public download. To retry, run the workflow manually on main with the same tag. It does not overwrite existing assets.

### Release history and roadmap

- **0.2.6** registers Joomla extension updates and adds verified GitHub release downloads.

- **0.2.5** includes the GPL v2 or later licence and copyright notices. No runtime or database changes.
- **0.2.4** adds a linked [BREDC](https://bredc.com) copyright notice to both dashboards and fixes the Actions heading in English and Norwegian Bokmål.
- [0.2.3](https://github.com/bredcextensions/bredc_shortlinks/releases/tag/v0.2.3) added compact administrator rows, Joomla usernames and public Copy and QR controls in the backend.
- [0.2.1](https://github.com/bredcextensions/bredc_shortlinks/releases/tag/v0.2.1) introduced compact frontend rows and permission-aware actions.
- Planned work includes creation limits, redirect-loop prevention and additional multilingual and subdirectory routing tests. Scheduled expiry and bulk import remain possible future additions.
