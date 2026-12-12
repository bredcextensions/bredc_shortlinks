# BREDC Shortlinks for Joomla

Create and manage short URLs on your own Joomla domain. A published menu item with alias `link` can turn a long destination into `https://example.org/link/guide`.

**[Download the 0.2.3 demo ZIP](dist/com_bredcshortlinks-0.2.3.zip)** · Joomla 6 · MySQL or MariaDB · English and Norwegian Bokmål

## Changes in 0.2.3

The administrator dashboard now uses the same rows as the frontend, with smaller controls, Joomla usernames, UTC timestamps and Block or Unblock. Copy and QR use the public URL. No permission changes.

## Changes in 0.2.1

Compact frontend rows show the short URL, Copy, QR, clicks and permitted actions. Edit and Delete open separate panels. Delete still requires permission and confirmation. No schema or access changes from 0.2.0.

## Upgrade from 0.1.1, 0.2.0 or 0.2.1

Back up the site and database. Upload the component ZIP via **System → Install → Extensions** over the existing component. Keep the current menu aliases. The installer adds missing click, block and deletion fields without resetting link data. Counts start at zero. Uninstall retains the table.

## First installation

1. Install the ZIP above. Under **Components → BREDC Shortlinks → Options**, grant **Create** only to trusted groups. This opens the dashboard and allows creation. Grant **Edit Own** for editing and toggling status. **Delete** permits deleting one's own links.
2. Publish a public **Shortlink redirect** menu item with alias `link` and hide it from navigation. Use SEF and URL rewriting for clean paths. Without a public redirect menu item, the component falls back to query URLs.
3. Add a restricted **My Shortlinks** menu item. Sign in on the frontend, paste a destination, and supply an optional alias. Aliases use 3–48 lowercase ASCII letters, digits and hyphens and must start with a letter or digit.
4. Exclude redirect routes from site and CDN page caching. Use HTTPS for clipboard access. When clipboard access fails the field can be copied manually.

## Managing links

Search by alias or destination. Each page shows up to ten links. Copy an active URL, display its QR code or download it as a PNG. QR generation runs in the browser using qrcode-generator 2.0.4 (MIT, see src/media/LICENSE.txt).

Changing the destination preserves the short address and its aggregate count. Counts reflect valid GET redirects, including bots and previews, not unique visitors. The component stores no visitor IP addresses or referrers. HEAD requests do not increment counts.

Disabling is reversible. Confirmed deletion clears the destination, owner and count, and reserves the alias permanently. Administrators with component access and Configure ACL & Options (core.admin) can manage all links and block or unblock them. A block prevents owner changes and public redirects. Unblocking restores the previous publication state.

## Demo acceptance checklist

- Confirm an existing SEF URL still resolves after upgrade. Create a temporary link, compare the copied URL and scanned QR, and check the counter after a signed-out visit.
- Edit the destination, disable the link, verify 404, then re-enable it. Test an administrator block separately. Verify a second member cannot see or modify the first member's links.
- Delete only the temporary test link, verify 404 and confirm alias reuse fails. Test both languages and page navigation.

## Build and tests

From the repository root, run with PHP 8.3+ and SQLite3 for the storage tests. The Node test uses jsqr as an independent decoder.

```sh
php -d zend.assertions=1 tests/check.php
php -d zend.assertions=1 tests/store.php
npm install --no-save --no-package-lock jsqr
node tests/qr.cjs
(cd src && zip -r ../com_bredcshortlinks-0.2.3.zip .)
```

## Roadmap

1. **Foundation and redirects** — shipped in 0.1.x.
2. **Management and QR codes** — 0.2.3 demo build. Live upgrade and bilingual acceptance pending.
3. **Before wider deployment** — configurable creation limits, local redirect-loop prevention, additional multilingual and subdirectory routing tests, and release packaging.
4. **Future options** — scheduled expiry and bulk import.
