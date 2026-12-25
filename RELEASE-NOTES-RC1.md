# BREDC Shortlinks 0.3.0-RC1

25 December 2026 · Release candidate for testing · GPL v2 or later

[Install the combined ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/3016951d417c60558a290850a0a86c051f39c38c/dist/pkg_bredcshortlinks-0.3.0-RC1.zip) · [Article editor guide](ARTICLE-EDITOR.md) · [Verification run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51808735113)

## What changes from 0.2.6

- Manage shortlinks in the Shortlinks tab of Joomla's frontend and administrator article forms. Create a link to the article, add destinations manually or select URLs detected in the text.
- Reuse the original link and click counter across article edits. Insert a dynamic tag with optional text or insert a literal URL.
- Preview individual and bulk replacements. Check match counts before applying. Undo the last replacement before saving if the article has not changed since.
- Review saved associations in the administrator. A separate check for pasted references runs when reviewing a deletion. RC1 recognises labelled tags and links relative to a Joomla subdirectory.
- Generate routes according to the saved article language, including English and Norwegian menus with an optional .html suffix.

## Installation and rollback

1. Use a test site and take a paired backup of site files and database. The verified platform was Joomla 6.2.2 with MySQL. See [the test matrix](package/MIGRATION.md).
2. Upload `pkg_bredcshortlinks-0.3.0-RC1.zip` under **System → Install → Extensions**. Use the combined archive for upgrades from 0.2.6 or beta 10. Leave the existing installation in place.
3. In **Manage → Extensions**, check the package, component and content plugin versions. New plugin installations are enabled. Upgrades preserve the plugin setting.
4. Verify the public redirect menu, author permissions and one article in each editor. Do not add the automated test feed to your site.
5. If rollback is necessary, restore files and database from the same backup together. Avoid uninstalling to downgrade.

SHA-256 for the combined ZIP

```
2978073482c633dd66a2dc643b3d9126c25fb1de8cc0bcca2266d4ce0ae2776c
```

## Limitations

Links are public even when created on a draft. Changing an existing shared destination affects every article using it. Disabling a link hides its dynamic tags. Literal URLs remain visible and return 404. Review warnings can miss old routes, other domains and generated content. Large article collections can take longer to review.

The production update feed remains on the stable channel. The external HTTPS test used an isolated registration. It did not migrate existing production sites.
