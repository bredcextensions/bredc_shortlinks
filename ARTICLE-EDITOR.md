# Using Shortlinks in Joomla articles

This guide covers the [0.3.0-RC1 test package](RELEASE-NOTES-RC1.md) and Joomla’s standard article editor layout.

## Create your first shortlink

1. Install [the combined package](dist/pkg_bredcshortlinks-0.3.0-RC1.zip) (component 0.3.0-RC1 and plugin 0.3.0-RC1) via System → Install → Extensions. New plugin installations enable **Content - BREDC Shortlinks**. Upgrades retain its current enabled or disabled state.
2. Use an account with article authoring rights and Create in BREDC Shortlinks. Open a new article from the administrator or a frontend article submission menu.
3. Open **Shortlinks**. Select the article checkbox for a link to the article itself, or add up to 20 HTTP(S) destinations with optional aliases. Both options can be used together. Save the article.
4. In the saved article use **Insert into article** at the current editor selection, or use **Copy tag** and paste a tag such as `{bredcshortlinks id 10}` into ordinary article text. Save again. The number identifies the link.
5. View the article. The tag becomes a clickable short URL. Only redirects count clicks.

**Example** — Select a destination in the Shortlinks tab, save the article, then enter a label such as “Read more” and use **Insert into article**. If Joomla assigned link ID 19, the editor inserts `{bredcshortlinks id 19 text="Read more"}`. Use the ID shown in your own article. The published page displays a clickable “Read more” link.

Short links are public even when created on drafts. Joomla still checks access at the destination. Editors with Shortlinks Create can see linked destinations. Do not use private URLs.

The list follows the article ID. Exact trimmed URLs reuse attached links first, then the current user's existing links. A different alias for a reused URL is rejected. Shared links retain their original owner and counter. Editing a shared destination in the dashboard affects every use. Inactive links stay inactive. Unrelated and inactive tags render empty. Copies of articles do not inherit associations.

The tab shows click totals at page load. To detach a link, select **Unlink on save** and save. Cancel discards the selection. Remove leftover tags from the article text yourself. Detached tags render empty. The destination, other articles and existing counters stay intact. Adding the same destination during the same save takes precedence over unlinking.

Permanent article deletion removes associations only. Disabling the plugin leaves links and mappings in place and stops rendering tags. Remove tags before disabling on a visible site.

Run `php tests/article-links.php` with SQLite3 for offline service checks. Run `php tests/article-editor-access.php` and `php tests/article-editor-field.php` for simulated access and language checks. Run `python3 package/build.py` from the repository root to build the component, plugin and combined package. Use the combined package when upgrading a standalone 0.2.6 installation.

## Regression checks for Joomla 6.2

1. Load both editors in new tabs. Check for one Shortlinks tab after other plugins add their fields. No diagnostic notice should appear.
2. Leave the article option unchecked on one save and select it on another. The checkbox must post 1 when selected. Joomla uses the XML default as the submitted value, so do not set default="0".
3. Add two identical destinations to a new article. Save and reopen through the opposite editor. Verify one shared tag and one self-link when selected. Save repeatedly and compare IDs.
4. Paste a tag as text. Viewing should add zero clicks. Following the link should add one. Disable the destination, check that the tag disappears, then enable it and verify it returns.
5. Try a malformed URL and a conflicting alias. Each must yield one complete error. Remove the invalid row and confirm Save & Close works.

## Find URLs and insert links

Open **Shortlinks** to scan the current article or press **Find article URLs** to refresh the list. The scan reads absolute HTTP and HTTPS links and plain text in the browser. It resolves relative anchor destinations, including query-only links, against the public Joomla root. Check the displayed absolute address before selecting a relative link, especially on nested SEF routes. It ignores code, scripts, existing associated destinations and the displayed short URLs. Select only the destinations to create on save. Detected and manual rows share a limit of 20. Scanning and saving selections leave the source text unchanged.

Save once to obtain link IDs. In the editor, position the cursor, return to Shortlinks and choose an action.

- **Copy tag** copies the displayed code. **Insert into article** inserts it at the editor selection.
- **Optional link text for tag** sets the visible label. For example, `{bredcshortlinks id 12 text="Visit BREDC"}` renders a link labelled Visit BREDC. Use plain text without braces, angle brackets or double quotes.
- **Insert short URL** inserts the URL directly. It stays in the article when the association is removed or the plugin is disabled. Only associated tags follow the plugin's display rules.

Tested with CodeMirror and TinyMCE. The package upgrades both child extensions. Run `python3 package/prepare-feed.py dist/pkg_bredcshortlinks-X.Y.Z.zip` on a future stable package to print candidate XML. It refuses prereleases. The package does not register a production package feed. Review the release asset, Joomla compatibility range, package ownership and existing component feed before enabling distribution.

## Preview, apply and undo

1. **Select all** and **Deselect all** act on detected destinations. Save up to 20 URLs including manual rows. Verify relative addresses against the displayed site root.
2. Use **Preview replacement** for one saved link. For a batch check **Select for replacement** on each link and choose **Preview selected**. Links marked for unlinking are excluded.
3. Review the URL pairs and match counts. Cancel leaves the article unchanged. Apply replaces matching anchor destinations and plain-text absolute URLs in one pass. Formatting is retained but editors may normalize markup.
4. Review Content. Return to Shortlinks to **Undo last replacement** before saving. One undo point is kept in this form only. Later edits block undo. Changes to the selection or article invalidate an open preview.
5. Direct URLs survive unlinking. Remove old references manually. Warnings cover missing tags and associated inactive or deleted routes.

## Administrator article usage

Choose **Linked to articles** or **No linked articles** and search. Article usage counts saved associations excluding Trash. Expand for editable article links. The delete dialog warns of affected articles. URLs pasted without an association are outside this count. Administrators see a separate possible-reference warning on deletion for matches in non-trashed article introductions and full text. Selecting **Delete** opens a review for that link. No deletion takes place until confirmation. The review checks public Shortlinks menu routes, relative forms, optional .html suffixes and ID tags with or without custom labels. Ordinary dashboard requests skip this article text scan. Other domains, historical menu URLs and dynamically generated markup can be missed. Examples in text can also trigger a warning.

The scanner skips existing local shortlink paths across public Shortlinks menus with or without .html, including links pasted from another article. Links on external domains remain eligible. On multilingual sites publish a public redirect menu per language. The saved article language is preferred. For an article set to All, the current interface language is used. A shared menu is preferred over an unrelated language. After changing language, save and reopen the article before inserting a URL. Previously inserted literal URLs are unchanged.

## Package migration

The testing workflow verifies fresh installation, standalone 0.2.6 and beta 10 upgrades, and a beta 10 snapshot rollback. See [migration notes](package/MIGRATION.md). The stable component feed remains unchanged.
