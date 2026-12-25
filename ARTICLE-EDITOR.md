# Article editor beta

For an isolated Joomla 6 test site with MySQL or MariaDB and BREDC Shortlinks 0.2.6 enabled.

1. Install [the companion plugin ZIP](dist/plg_content_bredcshortlinks-0.3.0-beta1.zip) via System → Install → Extensions. Enable **Content - BREDC Shortlinks** in Plugins.
2. Use an account with article authoring rights and Create in BREDC Shortlinks. Open a new article from the administrator or a frontend article submission menu.
3. Open **Shortlinks**. Select the article checkbox for a link to the article itself, or add up to 20 HTTP(S) destinations with optional aliases. Both options can be used together. Save the article.
4. Open the saved article and copy a displayed tag such as `{bredcshortlinks id 10}` into ordinary article text. Save again. The number identifies the link, not the article.
5. View the article. The tag becomes a clickable short URL. Only redirects count clicks.

Short links are public even when created on drafts. Joomla still checks access at the destination. Editors with Shortlinks Create can see linked destinations. Do not use private URLs.

The list follows the article ID. Exact trimmed URLs reuse attached links first, then the current user's existing links. A different alias for a reused URL is rejected. Shared links retain their original owner and counter. Editing a shared destination in the dashboard affects every use. Inactive links stay inactive. Unrelated and inactive tags render empty. Copies of articles do not inherit associations.

Permanent article deletion removes associations only. Disabling the plugin leaves links and mappings in place and stops rendering tags. Remove tags before disabling on a visible site.

Run `php tests/article-links.php` with SQLite3 for offline service checks. Build the plugin from the contents of `article-plugin/` with the manifest at ZIP root. The component ZIP alone does not include this beta.
