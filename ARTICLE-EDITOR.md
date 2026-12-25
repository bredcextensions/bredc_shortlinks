# Article editor beta 5

For an isolated Joomla 6 test site with MySQL or MariaDB using the standard article editor layout.

1. Install [the combined package](dist/pkg_bredcshortlinks-0.3.0-beta5.zip) (component 0.2.6 and plugin 0.3.0-beta5) via System → Install → Extensions. Enable **Content - BREDC Shortlinks** in Plugins.
2. Use an account with article authoring rights and Create in BREDC Shortlinks. Open a new article from the administrator or a frontend article submission menu.
3. Open **Shortlinks**. Select the article checkbox for a link to the article itself, or add up to 20 HTTP(S) destinations with optional aliases. Both options can be used together. Save the article.
4. In the saved article use **Insert into article** at the current editor selection, or use **Copy tag** and paste a tag such as `{bredcshortlinks id 10}` into ordinary article text. Save again. The number identifies the link, not the article.
5. View the article. The tag becomes a clickable short URL. Only redirects count clicks.

Short links are public even when created on drafts. Joomla still checks access at the destination. Editors with Shortlinks Create can see linked destinations. Do not use private URLs.

The list follows the article ID. Exact trimmed URLs reuse attached links first, then the current user's existing links. A different alias for a reused URL is rejected. Shared links retain their original owner and counter. Editing a shared destination in the dashboard affects every use. Inactive links stay inactive. Unrelated and inactive tags render empty. Copies of articles do not inherit associations.

The tab shows click totals at page load. To detach a link, select **Unlink on save** and save. Cancel discards the selection. Remove leftover tags from the article text yourself. Detached tags render empty. The destination, other articles and existing counters stay intact. Adding the same destination during the same save takes precedence over unlinking.

Permanent article deletion removes associations only. Disabling the plugin leaves links and mappings in place and stops rendering tags. Remove tags before disabling on a visible site.

Run `php tests/article-links.php` with SQLite3 for offline service checks. Run `php tests/article-editor-access.php` and `php tests/article-editor-field.php` for simulated access and language checks. Run `python3 package/build.py` from the repository root to assemble both ZIPs. For an existing standalone component 0.2.6 installation, the [plugin ZIP](dist/plg_content_bredcshortlinks-0.3.0-beta5.zip) is also available. The component ZIP alone does not include this beta.

## Regression checks for Joomla 6.2

1. Load both editors in new tabs. Check for one Shortlinks tab after other plugins add their fields. No diagnostic notice should appear.
2. Leave the article option unchecked on one save and select it on another. The checkbox must post 1 when selected. Joomla uses the XML default as the submitted value, so do not set default="0".
3. Add two identical destinations to a new article. Save and reopen through the opposite editor. Verify one shared tag and one self-link when selected. Save repeatedly and compare IDs.
4. Paste a tag as text. Viewing should add zero clicks. Following the link should add one. Disable the destination, check that the tag disappears, then enable it and verify it returns.
5. Try a malformed URL and a conflicting alias. Each must yield one complete error. Remove the invalid row and confirm Save & Close works.
