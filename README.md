# BREDC Shortlinks for Joomla

Create short URLs on your own Joomla domain. Members can manage their links from the frontend, while administrators can review and block links across the site.

**[Download the Joomla installer for v0.2.6](https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.2.6/com_bredcshortlinks-0.2.6.zip)** · [Release notes](https://github.com/bredcextensions/bredc_shortlinks/releases/latest) · [Report an issue](https://github.com/bredcextensions/bredc_shortlinks/issues)

| Example | URL |
| --- | --- |
| Address printed on a flyer | `https://example.org/link/guide` |
| Destination stored in Joomla | `https://example.org/resources/joomla-maintenance?utm_source=flyer` |

If the guide moves, edit the destination in Joomla. The printed address and its QR code keep working as long as you keep the same domain, menu path and alias.

## Contents

- [Screenshots](#screenshots)
- [Install the component](#install-the-component)
- [Configure permissions](#configure-permissions)
- [Set up the two menu items](#set-up-the-two-menu-items)
- [Create and test your first link](#create-and-test-your-first-link)
- [Manage links on the frontend](#manage-links-on-the-frontend)
- [Administer and moderate links](#administer-and-moderate-links)
- [Understand click counts and privacy](#understand-click-counts-and-privacy)
- [Upgrade or uninstall](#upgrade-or-uninstall)
- [Troubleshooting](#troubleshooting)
- [Licence](#licence)
- [Developer guide](#developer-guide)

## Screenshots

### Frontend · My Shortlinks

Members can create a short URL, copy it, download a QR code and manage their own links. The available actions depend on Joomla permissions.

![My Shortlinks on JoomlaDemo.xyz with the creation form, click count, Copy link, QR code, Edit and Disable controls](docs/screenshots/frontend.jpg)

### Backend · All short links

Administrators can search across owners and block or delete links. This example shows the same link filtered by destination in Joomla Administrator’s dark theme.

![All short links on JoomlaDemo.xyz showing a filtered result with its owner, UTC timestamp, clicks and administrator actions](docs/screenshots/backend.jpg)

## Install the component

| Requirement | Details |
| --- | --- |
| CMS | Joomla 6 |
| Database | MySQL or MariaDB |
| Component | `com_bredcshortlinks` |
| Included languages | English (`en-GB`) and Norwegian Bokmål (`nb-NO`) |
| Browser | Use a current browser with JavaScript enabled for Copy and QR. Use HTTPS for clipboard access. |

1. Download **[com_bredcshortlinks-0.2.6.zip](https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.2.6/com_bredcshortlinks-0.2.6.zip)**. GitHub's **Source code** archives contain the whole repository and are unsuitable for the Joomla installer.
2. Sign in to Joomla Administrator and open **System → Install → Extensions**.
3. Select **Upload Package File** and upload the ZIP without extracting it.
4. Open **Components → BREDC Shortlinks**. A first installation starts with an empty list.

Already using BREDC Shortlinks? Follow the [upgrade instructions](#upgrade-or-uninstall).

> [!IMPORTANT]
> Version 0.2.6 is an early release. Limit creation to trusted users. Anyone with creation rights can publish links to external websites. Configurable creation limits and full protection against redirect loops are still planned.

## Configure permissions

Open **Components → BREDC Shortlinks → Options → Permissions**. Select the group that should manage short links, adjust the following permissions and save.

| Permission | What it allows |
| --- | --- |
| Create (`core.create`) | Open **My Shortlinks**, list one's own links and create new ones. Required for frontend access. |
| Edit Own (`core.edit.own`) | Change the destination and disable or enable one's own links. |
| Delete (`core.delete`) | Permanently delete one's own links after confirmation. |
| Access Administration Interface (`core.manage`) | Access the component in Joomla Administrator. The all-links dashboard also checks `core.admin`. |
| Configure ACL & Options (`core.admin`) | Configure the component and manage links across all owners in the backend. |

**Suggested member setup** — Allow **Create** and **Edit Own**. Leave **Delete** ungranted unless members should be able to remove links permanently. Check the calculated permissions for inherited grants or denials. Members do not need administrator permissions.

If your site allows open registration, consider a dedicated group for approved link creators. Granting **Create** to **Registered** gives that capability to every member who inherits it.

## Set up the two menu items

In Joomla Administrator, open **Menus**, select a site menu and choose **New** for each item. Under **Menu Item Type**, select the corresponding BREDC Shortlinks layout.

| Setting | Public redirect | Member dashboard |
| --- | --- | --- |
| Menu item type | **Shortlink redirect** | **My Shortlinks** |
| Example title | Link | My Shortlinks |
| Example alias | `link` | `my-shortlinks` |
| Access | **Public** | **Registered** or a viewing access level for your approved group |
| Status | Published | Published |
| Display in Menu | No | Yes |

### Public redirect

Use a top-level menu item for a short path such as `/link/guide`. Under **Link Type**, set **Display in Menu** to **No** to hide it from navigation. Keep the item published. The bare path `/link` has no alias to resolve and can return 404.

The menu alias defines the prefix. Choose `go` instead of `link` for addresses such as `/go/guide`. Choose it before distributing links or printing QR codes. Changing it later can break existing addresses.

For clean paths, check **System → Global Configuration → Site → SEO Settings**. Enable **Search Engine Friendly URLs**. Enable **Use URL Rewriting** only when your web server is configured for it. Without a matching public redirect menu item, the component falls back to a URL such as `/index.php?option=com_bredcshortlinks&view=go&code=guide`.

### Member dashboard

The viewing access level controls who sees the menu item. The component separately checks **Create** when a user opens it. Align these settings so members who see **My Shortlinks** can use it.

## Create and test your first link

1. Sign in to the frontend as a member of the authorised group and open **My Shortlinks**.
2. Paste `https://example.org/resources/joomla-maintenance?utm_source=flyer` into **Destination URL**, or use a page on your own site.
3. Enter `guide` in **Custom alias**. Leave it blank to generate an eight-character hexadecimal alias.
4. Select **Create short link**, then **Copy link**. With the example menu setup, the address ends in `/link/guide`.
5. Open the copied URL in a private browser window. Confirm that it reaches the expected destination without requiring a Joomla sign-in.
6. Refresh **My Shortlinks** and check the click count. Select **QR code** and scan it to verify the same address.

### Destination and alias rules

- Use an absolute HTTP or HTTPS URL with a host, up to 2,048 bytes. Relative paths, embedded login credentials, unescaped spaces and URLs containing `com_bredcshortlinks` are rejected.
- Use 3–48 lowercase letters (`a–z`), digits or hyphens for a custom alias. Start with a letter or digit. For example, `summer-2027` is valid, while `Summer_2027` is invalid.
- Aliases are unique across the site. Disabled and deleted links still reserve their aliases.
- Point to the final destination. Avoid sending a short URL back to itself or creating a chain that returns to the original URL.

## Manage links on the frontend

**My Shortlinks** lists your own links, newest first, with ten results per page. Search by alias or destination. Use **Previous** and **Next** to move between pages.

| Action | Result |
| --- | --- |
| **Copy link** | Copies the active short URL. If the browser blocks clipboard access, copy the selected text manually. |
| **QR code → Download PNG** | Generates a QR image of the short URL in your browser and saves it as a PNG. |
| **Edit** | Changes the destination while retaining the alias and click count. |
| **Disable** | Temporarily stops redirects. Visitors receive a 404 response. |
| **Enable** | Restores a disabled link unless an administrator has blocked it. |
| **Delete** | Opens a confirmation panel. Tick the checkbox and confirm to remove the link permanently. |

> [!WARNING]
> Deletion clears the destination, owner and click count. The alias stays reserved so someone else cannot reuse an address you previously shared. Choose **Disable** if you may need the link again.

## Administer and moderate links

Open **Components → BREDC Shortlinks** to review links across all owners. The compact dashboard shows the public URL, destination, Joomla username, creation time in UTC, click count and available actions. If Joomla can no longer find the account, the owner appears as **Unknown user**.

| Situation | Recommended action |
| --- | --- |
| A destination has moved | **Edit** the existing link so printed copies and QR codes remain usable. |
| A campaign is paused | **Disable** the link. An owner with **Edit Own** can enable it again. |
| A destination is under review | **Block** the link. Public redirects stop and the owner cannot change it. |
| The review is complete | **Unblock** the link. A disabled link stays disabled after unblocking. |

A published, unblocked link returns an HTTP **302** redirect. Unknown, disabled, blocked and deleted aliases return **404**.

## Understand click counts and privacy

The counter records successful GET redirect requests handled by the component. It measures requests, so one person can generate several clicks. Bots and link previews can also increase the count. HEAD requests do not increment it. The counter cannot confirm whether the destination page finished loading.

- Exclude redirect paths from page and CDN caches. A cached redirect can bypass the counter or keep sending visitors to an old destination.
- The component stores an aggregate count without recording visitor IP addresses or referrers. Your web server, CDN and destination website may keep separate logs.
- QR generation runs locally in the browser. The bundled [QR Code Generator](src/media/LICENSE.txt) uses the MIT licence.
- Treat every published link as public. Avoid destinations containing private tokens or one-time login links.

## Upgrade or uninstall

**One-time setup for 0.2.5 and earlier** — Install 0.2.6 manually using the steps below. This registers the [BREDC Shortlinks update site](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml). Keep the update site enabled under **System → Update → Update Sites**.

**Subsequent versions** — Open **System → Update → Extensions**, select **Check for Updates**, then select BREDC Shortlinks and **Update** when a compatible version is available. The feed includes a SHA-256 checksum for the installer. Your server needs HTTPS access to GitHub, its raw content host and its release asset downloads.

### Manual upgrade

1. Back up the Joomla files and database.
2. Upload the new component ZIP over the installed version through **System → Install → Extensions**. Keep the existing menu items and aliases.
3. When upgrading from 0.1.1, the installer adds missing click, block and deletion fields. Existing links start with zero recorded clicks. Upgrades from 0.2.x retain existing counters.
4. Open a previously shared link while signed out. Verify its destination, then check the member dashboard and administrator list.
5. Test a temporary link by disabling and re-enabling it. Confirm that the first visit returns 404 and the second redirects.

**Uninstalling** removes the component but retains the database table `#__bredcshortlinks_links`. Treat that table as stored site data when retiring the extension.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| **My Shortlinks** is visible but returns 403 | Check the member's calculated **Create** permission for BREDC Shortlinks. Menu access alone cannot open the dashboard. |
| A member cannot see **My Shortlinks** | Check the menu item's publication status, viewing access level and the menu module's page assignment. |
| **Edit**, **Disable** or **Delete** is missing | Check **Edit Own** or **Delete** and whether an administrator blocked the link. |
| The short URL contains `index.php?option=...` | Verify the **Shortlink redirect** menu item is published and Public. Check Joomla's SEF settings. |
| A shared link returns 404 | Check the full prefix and alias, publication state and administrator block. Verify that the menu path has not changed. |
| Copy or QR does not work | Test an active link over HTTPS. Check JavaScript, clipboard permission and whether the browser loads files from `/media/com_bredcshortlinks/`. Clear stale caches after upgrades. |
| A click is missing or the old destination opens | Refresh the dashboard and check for cached redirects at the site, proxy or CDN. |
| The administrator dashboard returns 403 | Verify component administration access and **Configure ACL & Options**. |

When [reporting an issue](https://github.com/bredcextensions/bredc_shortlinks/issues), include the Joomla, PHP and component versions, the affected dashboard, the user group's calculated permissions and steps to reproduce with a sample URL. Remove private destinations, credentials and account details from screenshots.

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

### Publish an update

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
