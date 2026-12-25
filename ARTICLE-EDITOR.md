# Article editor beta 6

For an isolated Joomla 6 test site with MySQL or MariaDB using the standard article editor layout.

1. Install [the combined package](dist/pkg_bredcshortlinks-0.3.0-beta6.zip) (component 0.2.6 and plugin 0.3.0-beta6) via System → Install → Extensions. New plugin installations enable **Content - BREDC Shortlinks**. Upgrades retain its current enabled or disabled state.
2. Use an account with article authoring rights and Create in BREDC Shortlinks. Open a new article from the administrator or a frontend article submission menu.
3. Open **Shortlinks**. Select the article checkbox for a link to the article itself, or add up to 20 HTTP(S) destinations with optional aliases. Both options can be used together. Save the article.
4. In the saved article use **Insert into article** at the current editor selection, or use **Copy tag** and paste a tag such as `{bredcshortlinks id 10}` into ordinary article text. Save again. The number identifies the link, not the article.
5. View the article. The tag becomes a clickable short URL. Only redirects count clicks.

Short links are public even when created on drafts. Joomla still checks access at the destination. Editors with Shortlinks Create can see linked destinations. Do not use private URLs.

The list follows the article ID. Exact trimmed URLs reuse attached links first, then the current user's existing links. A different alias for a reused URL is rejected. Shared links retain their original owner and counter. Editing a shared destination in the dashboard affects every use. Inactive links stay inactive. Unrelated and inactive tags render empty. Copies of articles do not inherit associations.

The tab shows click totals at page load. To detach a link, select **Unlink on save** and save. Cancel discards the selection. Remove leftover tags from the article text yourself. Detached tags render empty. The destination, other articles and existing counters stay intact. Adding the same destination during the same save takes precedence over unlinking.

Permanent article deletion removes associations only. Disabling the plugin leaves links and mappings in place and stops rendering tags. Remove tags before disabling on a visible site.

Run `php tests/article-links.php` with SQLite3 for offline service checks. Run `php tests/article-editor-access.php` and `php tests/article-editor-field.php` for simulated access and language checks. Run `python3 package/build.py` from the repository root to assemble both ZIPs. For an existing standalone component 0.2.6 installation, the [plugin ZIP](dist/plg_content_bredcshortlinks-0.3.0-beta6.zip) is also available. The component ZIP alone does not include this beta.

## Regression checks for Joomla 6.2

1. Load both editors in new tabs. Check for one Shortlinks tab after other plugins add their fields. No diagnostic notice should appear.
2. Leave the article option unchecked on one save and select it on another. The checkbox must post 1 when selected. Joomla uses the XML default as the submitted value, so do not set default="0".
3. Add two identical destinations to a new article. Save and reopen through the opposite editor. Verify one shared tag and one self-link when selected. Save repeatedly and compare IDs.
4. Paste a tag as text. Viewing should add zero clicks. Following the link should add one. Disable the destination, check that the tag disappears, then enable it and verify it returns.
5. Try a malformed URL and a conflicting alias. Each must yield one complete error. Remove the invalid row and confirm Save & Close works.

## Beta 6 editor workflow

Open **Shortlinks** to scan the current article or press **Find article URLs** to refresh the list. The scan reads absolute HTTP and HTTPS links and plain text in the browser. It ignores code, scripts, existing associated destinations and the displayed short URLs. Select only the destinations to create on save. Detected and manual rows share a limit of 20. The source article is not rewritten.

Save once to obtain link IDs. In the editor, position the cursor, return to Shortlinks and choose an action.

- **Copy tag** copies the displayed code. **Insert into article** inserts it at the editor selection.
- **Optional link text for tag** sets the visible label. For example, `{bredcshortlinks id 12 text="Visit BREDC"}` renders a link labelled Visit BREDC. Use plain text without braces, angle brackets or double quotes.
- **Insert short URL** inserts the URL directly. It stays in the article when the association is removed or the plugin is disabled. Only associated tags follow the plugin's display rules.

Tested with CodeMirror and TinyMCE. The package includes the unchanged component 0.2.6. Run `python3 package/prepare-feed.py dist/pkg_bredcshortlinks-X.Y.Z.zip` on a future stable package to print candidate XML. It refuses prereleases. No package feed is registered or published. Review the release asset, Joomla compatibility range, package ownership and existing component feed before enabling distribution.
