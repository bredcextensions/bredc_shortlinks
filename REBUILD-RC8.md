# RC8 update site status

Open Components → BREDC Shortlinks → Update site status in Joomla administration. The page requires administration rights for Shortlinks and Installer and permission to change Installer state. Viewing the page leaves update registrations alone. Check the Shortlinks host, feed classification, enabled state and owners. Expand the other registrations to assess the wider impact. Full addresses, query strings and download keys are omitted.

## Before a rebuild

Use this action only for an independently approved maintenance window with a current paired files and database backup and a verified recovery procedure. Pause concurrent installations and update checks. Record the complete existing mappings and settings securely. Resolve missing, duplicate or unexpected sites first. Leave the confirmation unchecked if any ownership is unclear.

## What the button does

The Shortlinks form invokes Joomla’s site-wide rebuild and preserves existing Shortlinks registrations, including disabled sites and shared owners. It cannot recover previously lost settings. Joomla’s standard Rebuild button remains independent. Other extensions may lose custom sites or regain enabled status. Database rollback cannot undo external plugin side effects.

Only after approval, review the inventory, acknowledge the backup and global scope, and submit once. The review is valid for ten minutes. A newer preview replaces it. If an older tab submits, Joomla refuses that request without consuming the latest review. A matching submission consumes its review even if the checkbox was omitted. Changes to the reviewed registrations require a fresh review. If the operation stops, inspect all registrations before taking any further action.

## Reconcile

Compare URLs and owner sets, including shared sites, custom settings and opt-outs. IDs and cached offers may change. Review unrelated registrations separately before resuming scheduled checks. Never disable a shared registration on behalf of a single owner. Recover uncertain mappings on a separate copy from the paired backup first. Do not use the disposable SQL fixtures on an operating site.
