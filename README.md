# BREDC Shortlinks for Joomla

Create short URLs on your own Joomla domain. Members can manage their links from the frontend, while administrators can review and block links across the site.

**[Download the Joomla installer for v0.3.1](https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.3.1/pkg_bredcshortlinks-0.3.1.zip)** · [Release notes](https://github.com/bredcextensions/bredc_shortlinks/releases/latest) · [Report an issue](https://github.com/bredcextensions/bredc_shortlinks/issues)

| Example | URL |
| --- | --- |
| Address printed on a flyer | `https://example.org/link/guide` |
| Destination stored in Joomla | `https://example.org/resources/joomla-maintenance?utm_source=flyer` |

If the guide moves, edit the destination in Joomla. The printed address and its QR code keep working as long as you keep the same domain, menu path and alias.

## Quick start

BREDC Shortlinks 0.3.1 supports Joomla 6 with MySQL or MariaDB. The component includes English and Norwegian Bokmål.

1. Upload the installer ZIP under **System → Install → Extensions**. Use the release asset named `pkg_bredcshortlinks-0.3.1.zip`.
2. Under **Components → BREDC Shortlinks → Options → Permissions**, grant **Create** and **Edit Own** to a trusted group. Grant **Delete** separately if needed.
3. Publish a public **Shortlink redirect** menu item with alias `link` and hide it from navigation. Publish **My Shortlinks** for the authorised group.
4. Sign in on the frontend, create a link and test the copied URL in a private window.

> [!IMPORTANT]
> Limit creation to trusted users. Version 0.3.1 allows external destinations and does not yet include creation limits or full redirect-loop prevention.

## Shortlinks in articles

The package includes the component and **Content - BREDC Shortlinks**. New plugin installations enable it. Updates preserve your preference. In a Joomla article, open **Shortlinks**, select an address found in the content and save. Preview replacements before applying them. Check every occurrence, including formatted links. Undo the last replacement before saving if needed. Use the generated tag for a custom label. A disabled link stops redirecting and its generated tag disappears. Replace literal URLs manually using the suggested original address, then rescan.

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

Back up files and database together. Upgrade 0.2.6 through Joomla or install the combined ZIP over your existing component. Earlier versions can use the ZIP manually. Verify your links and the package update site. Review shared or disabled sites before changing any settings. See the [upgrade and removal instructions](https://docs.bredc.com/extensions/extensions-components/bredc-shortlinks#upgrade-or-uninstall) before changing an existing installation.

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

### Build and verify

Run `python3 package/build.py /tmp/pkg_bredcshortlinks-0.3.1.zip` with a new output path. Then run `python3 package/verify.py /tmp/pkg_bredcshortlinks-0.3.1.zip`. Only the 47 files in package/files.txt are distributed.

The [package feed](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml) and [standalone migration feed](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml) deliver the same combined installer. Verify the public asset before advancing either feed. Keep existing releases immutable.

### Release history and roadmap

- **0.3.1** displays BREDC Shortlinks for the component and BREDC Shortlinks Package for the package in Joomla.
- **0.3.0** adds article integration, preview and undo, unavailable-link guidance and administrator update-site review.

- **0.2.6** registers Joomla extension updates and adds verified GitHub release downloads.

- **0.2.5** includes the GPL v2 or later licence and copyright notices. No runtime or database changes.
- **0.2.4** adds a linked [BREDC](https://bredc.com) copyright notice to both dashboards and fixes the Actions heading in English and Norwegian Bokmål.
- [0.2.3](https://github.com/bredcextensions/bredc_shortlinks/releases/tag/v0.2.3) added compact administrator rows, Joomla usernames and public Copy and QR controls in the backend.
- [0.2.1](https://github.com/bredcextensions/bredc_shortlinks/releases/tag/v0.2.1) introduced compact frontend rows and permission-aware actions.
- Planned work includes creation limits, redirect-loop prevention and additional multilingual and subdirectory routing tests. Scheduled expiry and bulk import remain possible future additions.
