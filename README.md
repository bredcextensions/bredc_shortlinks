# BREDC Shortlinks for Joomla

BREDC Shortlinks will let authorised users create and manage short URLs from the Joomla frontend. Visitors can open a published short link without signing in. The site owner keeps the links on their own domain and controls who can create them.

**0.1.1 · Demo build** — Joomla 6 with MySQL/MariaDB. Includes frontend creation, manual copying, disabling and redirects. Editing, moderation, rate limits and pagination remain planned. Use trusted accounts only. Uninstall retains the links table.

## Install and test

1. Download [the component ZIP](dist/com_bredcshortlinks-0.1.1.zip) and upload it under System → Install → Extensions.
2. Under Components → BREDC Shortlinks → Options, grant Create and Edit Own only to trusted groups. Super Users can test directly.
3. Add a public **Shortlink redirect** menu item with alias `go` and hide it from menu display. Enable SEF for short paths. Without this menu item the component uses a query URL.
4. Add a restricted **My Shortlinks** menu item or sign in on the frontend and open `index.php?option=com_bredcshortlinks&view=links`.
5. Create an alias, copy the address and open it signed out. Disable it and check for 404. Exclude redirect routes from page caches.

Run `php -d zend.assertions=1 tests/check.php` for validation tests. Build from inside src with `zip -r ../com_bredcshortlinks-0.1.1.zip .`.

## Frontend workflow

An editor wants a memorable address for a newsletter article.

1. Open **My Shortlinks** from the site menu and select **New link**.
2. Paste `https://example.org/blog/joomla-maintenance-guide?utm_source=newsletter`.
3. Enter `guide` as the alias or leave it blank to generate one.
4. Save and copy `https://example.org/go/guide` for the newsletter.
5. If the article moves, edit the destination in **My Shortlinks**. The printed or shared URL stays the same.

The example assumes search engine friendly URLs and a public menu item with the alias `go`. The component will generate the actual URL using the site's routing settings.

## Proposed first release

Target Joomla 6 with a single component, `com_bredcshortlinks`. Provide English and Norwegian Bokmål language files for both the frontend and administration area.

| Role | Planned access |
| --- | --- |
| Visitor | Follow published links. Unknown and disabled aliases return the same 404 page. |
| Authorised member | Create links, search and copy their own links, change destinations and disable links they own. |
| Administrator | Configure Joomla permissions, review all links and block abusive redirects. Only administrators can lift a block. |

Link creation will be restricted to explicitly authorised groups by default. Anyone with a published short URL can use it, so editors should avoid destinations containing private tokens.

## Development plan

| Milestone | Work | Completion check |
| --- | --- | --- |
| 1. Component foundation | Build the Joomla manifest, site and administrator MVC structure, database install scripts, permissions and language files. | Install a ZIP on a clean Joomla 6 test site and open both component areas with the appropriate permissions. |
| 2. Create and resolve links | Add the frontend form, destination validation, alias generation, public router and redirect handler. | A member creates a link and a signed-out visitor reaches the exact destination, including its query string and fragment. |
| 3. My Shortlinks | Add a searchable, paginated list with copy, edit and disable actions. | Two members can manage their own links. Direct requests for another member's records are denied. Disabling a link stops redirects. |
| 4. Administration and abuse controls | Add site-wide search, administrator blocking, configurable creation limits and permission settings. | A blocked link stays unavailable after owner edits. Excess creation attempts are refused. |
| 5. Release preparation | Test routing, permissions, translations, keyboard navigation, mobile layouts and upgrades. Document installation and menu setup. | A fresh install and an upgrade both pass the frontend workflow in both languages. Existing short URLs survive the upgrade. |

## Implementation decisions to test

- **Storage** — Keep the alias, destination, owner, publication state, administrator block and timestamps in `#__bredcshortlinks_links`. Enforce alias uniqueness in the database. Retry generated collisions and show a clear error for a conflicting custom alias.
- **Stable addresses** — Use lowercase letters, digits and hyphens for aliases. Keep aliases fixed after creation and reserve disabled aliases so old links cannot be reassigned.
- **Redirects** — Use HTTP 302 with `Cache-Control: no-store` so editors can change destinations. Resolve only the stored destination. Ignore incoming query parameters and reject links back into the local short-link route.
- **Validation** — Accept absolute HTTP and HTTPS URLs with a host. Reject embedded credentials, control characters and unsupported schemes. Validate on creation and every edit.
- **Permissions** — Check Joomla permissions and record ownership on the server for every management action. Require POST and a valid Joomla CSRF token for changes.
- **Routing** — Test with search engine friendly URLs on and off, URL rewriting, multilingual menus and Joomla installed in a subdirectory. Keep public redirects separate from the restricted management menu.

## Later possibilities

Consider expiry dates, QR codes, aggregate click counts and bulk import after the core workflow is stable. Define what analytics data to retain and for how long before adding tracking.
