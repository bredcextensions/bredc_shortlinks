# BREDC Shortlinks 0.4.0-RC2

26 December 2026 · Testing only · Joomla 6

Back up the test site before installing. Use the [combined installer](dist/pkg_bredcshortlinks-0.4.0-RC2.zip) through System → Install → Extensions. For Install from URL, copy the raw ZIP address from a verified testing commit. Do not uninstall an existing package before upgrading. Verify the package, component, content plugin, editor button and task plugin in Manage Extensions.

## Changes since RC1

- Each repeated Copy, QR, download, edit, enable, block and trash action identifies its alias to assistive technology. The edit and trash dialogs use their headings as names. Opening the trash review focuses the confirmation checkbox without selecting it.
- The picker associates its warning with the dialog and label field. Editing an invalid label clears its old error. Press Escape to cancel and return to the editor. The existing 120-character limit still applies.
- Administrators can continue to give members permission to edit their own articles separately from Shortlinks Create. Users without Shortlinks Create can still edit their own articles if Joomla allows it. They do not see the picker or association controls.
- As in RC1, the package can disable a redundant legacy registration when both standard feeds are active and exclusively assigned to the correct component and package. It leaves shared sources alone. Verify the package feed after installation.

## Using the extension

1. Publish a public redirect menu item and a separate member list menu item. Grant trusted members Create and Edit Own for Shortlinks. Editing an article requires its own Joomla permissions. Keep Delete restricted.
2. In the article Shortlinks tab, create or attach a link. Save and reopen the article. Select plain text outside existing links. Choose BREDC Shortlinks in CodeMirror or CMS Content → BREDC Shortlinks in TinyMCE. Insert a labelled tag or a URL. Check the public article and the destination before distributing it.
3. Use Options to choose 256, 512 or 1024 pixels. Active links offer PNG and printable SVG downloads. Test the QR code after printing. Dashboard expiry notices are off by default. Select 1, 3, 7, 14 or 30 days for the ten earliest active expirations in UTC. These notices do not send email.
4. Filter the dashboard before exporting CSV. Export includes permitted matching links across pages. Bulk changes affect only selected links, with a ten-minute undo for eligible unchanged rows. Trashed links keep their aliases. Restoring leaves the link disabled. Previously erased destinations cannot be recovered.
5. Optional maintenance is disabled on first installation. To opt in, enable Task - BREDC Shortlinks, create a daily statistics maintenance task in Joomla Scheduled Tasks and confirm a successful execution. Each run removes up to 500 expired daily statistics and 500 obsolete quota entries. The default history window is 365 days. Lifetime totals and trashed links are retained.

## Testing and release status

The RC2 workflow tests RC1 upgrades on Joomla 6.0.0, 6.1.0 and 6.2.2 with PHP 8.3, 8.4 and 8.5 on MySQL and MariaDB 11.4. It also tests fresh installation and upgrades from 0.3.1 and Betas 1–5 on Joomla 6.2.2 with PHP 8.4 and MySQL.

Use disposable sites for permission and scheduler tests. The Firefox fixtures edit and save articles in CodeMirror and TinyMCE, then repeat with Shortlinks Create removed. The Chromium checks cover keyboard access, CSV, QR and trash operations. Screen-reader checks sample specific announcements and are not a full accessibility audit.

This candidate is for testing only. Stable releases, update feeds and production documentation are managed separately.
