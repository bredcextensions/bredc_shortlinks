# BREDC Shortlinks 0.4.0-RC1

26 December 2026 · Testing only · Joomla 6

Back up the test site before installing. Use the [combined installer](dist/pkg_bredcshortlinks-0.4.0-RC1.zip) through System → Install → Extensions. For Install from URL, copy the raw ZIP address from a verified testing commit. Do not uninstall an existing package before upgrading. Verify the package, component, content plugin, editor button and task plugin in Manage Extensions.

## Changes from Beta 5

- An RC1 installation checks for two enabled standard update feeds. If the legacy component and current package registrations are exclusive, unmodified and correctly associated, RC1 disables the legacy feed. The registration stays in Joomla. No global update-site rebuild is required. Custom or shared registrations need manual review.
- The QR button identifies its panel. Opening it moves focus to the size selector. Escape from the panel closes it and returns focus to the button. The preview has an accessible name. Keyboard focus is visible in the dashboard.
- The editor picker focuses the link selector, limits labels to 120 characters and returns focus to an invalid label. Escape cancels insertion.

## Using the extension

1. Publish a public redirect menu item and a separate member list menu item. Grant trusted members Create and Edit Own for Shortlinks. Editing an article requires its own Joomla permissions. Keep Delete restricted.
2. In the article Shortlinks tab, create or attach a link. Save and reopen the article. Select plain text outside existing links. Choose BREDC Shortlinks in CodeMirror or CMS Content → BREDC Shortlinks in TinyMCE. Insert a labelled tag or a URL. Check the public article and the destination before distributing it.
3. Use Options to choose 256, 512 or 1024 pixels. Active links offer PNG and printable SVG downloads. Test the QR code after printing. Dashboard expiry notices are off by default. Select 1, 3, 7, 14 or 30 days for the ten earliest active expirations in UTC. These notices do not send email.
4. Filter the dashboard before exporting CSV. Export includes permitted matching links across pages. Bulk changes affect only selected links, with a ten-minute undo for eligible unchanged rows. Trashed links keep their aliases. Restoring leaves the link disabled. Previously erased destinations cannot be recovered.
5. Optional maintenance is disabled on first installation. To opt in, enable Task - BREDC Shortlinks, create a daily statistics maintenance task in Joomla Scheduled Tasks and confirm a successful execution. Each run removes up to 500 expired daily statistics and 500 obsolete quota entries. The default history window is 365 days. Lifetime totals and trashed links are retained.

## Test coverage

The current workflow tests fresh installation, updates from 0.3.1 and 0.4.0 Betas 1–5, repeat installation, CSV and QR downloads, keyboard controls, trash, quota and scheduling. The Firefox test uses disposable Registered users with explicit Edit Own article and Shortlinks Create permissions. Never run the fixture scripts against an existing site.
