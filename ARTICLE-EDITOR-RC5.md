# Shortlinks 0.3.0 · Administrator and editor guide

## Install or upgrade

Use a paired database and site-file backup and test on a copy first. Install the combined package through System → Install → Extensions. In Manage Extensions, verify the package, component and Content – BREDC Shortlinks plugin show the same version. New installs enable the plugin. An existing plugin opt-out should remain unchanged. The Shortlinks tab requires the content plugin, article edit access and a layout that renders the plugin fields.

## Edit an article

1. Open the article through its current Edit action. After switching editors, close the previous form and open the article again. Avoid bookmarking the form URL. If Joomla reports that direct access is not permitted, return to the article and use Edit.
2. In CodeMirror or TinyMCE, enter an ordinary destination URL or linked text. Open Shortlinks and choose Find article URLs. Select up to 20 destinations including manual rows. Save to create or associate links. A short URL can be public even when the article is unpublished.
3. Use Preview replacement on one row, or select rows and use Preview selected. Check each destination and count. Apply changes returns to the content. Reopen Shortlinks to undo the last replacement before saving. Review the final text and formatting.
4. Use a labelled tag when the rendered link should follow the active association. For example, replace 123 with the real link ID in `{bredcshortlinks id 123 text="Read more"}`. Verify the rendered article in the intended language.
5. An unassociated reference may still work. Confirm it before saving. For disabled links, expand the warning, review the original destination and edit the literal URL or tag manually. Rescan before saving. Blocked and deleted links receive no replacement suggestion. Disabling a link suppresses rendered tags, while literal URLs remain in article content.

## Update sites and recovery

RC5 keeps the existing component feed. A stable build declaring the package feed can transfer a dedicated registration. Disabled, customised and shared sites require individual review. A conflict warning means the installer stopped before replacing children. Compare the site URL, extension owner and sharing before changing anything.

**Rebuild Update Sites can reset opt-outs.** This Joomla operation affects the whole site. Avoid it as a routine Shortlinks upgrade step. Before an authorised rebuild, record the URLs, extension owners, enabled settings and any shared or customised registrations. Take a recoverable site backup. Pause automated update operations during the maintenance window.

After a rebuild, go to System → Update Sites and search for Shortlinks. Match by exact URL and extension owner because numeric site IDs can change. Confirm the site is dedicated to the expected extension. Reapply any previous opt-out using Disable and reopen the list to confirm. Check for a second active owner. A disabled standard feed does not restore a custom URL or shared mapping. If those changed, keep automated updates paused and reconcile the affected extensions with the recorded configuration before continuing. Do not disable another extension's shared site or use runner SQL on a live installation.

After changes to Joomla URL suffix settings, verify the running site sees the new setting before testing .html links. If results differ between processes, check PHP cache revalidation with the host.
