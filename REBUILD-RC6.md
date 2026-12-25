# Shortlinks RC6 · Rebuild and recovery

## Scope

The opt-in service is `Bredc\Component\Bredcshortlinks\Administrator\UpdateSiteRebuild::run()`. It is shipped in the component and invoked explicitly in a bootstrapped Joomla administrator process. There is no new public route, scheduled task, global plugin or modified core file. The ordinary Joomla **Rebuild Update Sites** button does not invoke it. Joomla's standard operation can reset opt-outs and replace non-manifest registrations. Do not assume the service can recover state already lost before it was invoked.

## Before an authorised rebuild

1. Take paired file and database backups, including all update-site and extension mapping tables. Record the affected extension identities, feed URLs, sharing and enabled status privately. Do not expose download keys.
2. Pause competing installation and update operations. Verify Joomla's extension plugin is enabled, all affected tables support transactions, and the administrator has core.admin and core.edit.state on com_installer. The operation rebuilds update sites globally. It only protects sites mapped to the Shortlinks package or component.
3. Review all registrations. Only unique HTTPS extension feeds are supported. Treat a duplicate URL, an unexpected manifest endpoint or a conflicting owner as a reason to stop. Test first on a disposable copy with the actual extensions and update plugins.
4. The integration uses Joomla's application database service and update-sites model. Call it only inside an authorised administrator operation. It snapshots URLs, names, types, enabled settings, extra query values and complete owner lists in memory. It restores missing registrations, checks the resulting mappings and rolls back if verification fails. It uses Joomla transaction nesting and savepoints. Do not mix direct driver transactions or non-transactional plugins with this integration.

## Afterward

Compare mapped owners and settings by exact URL, not numeric update-site ID. Check opt-outs, custom endpoints and all owners of shared registrations. Review other extensions separately. Update cache timestamps and pending offers may be regenerated. Run discovery only on approved enabled sites. Re-enable routine operations once the configuration has been reconciled.

If the standard button was already used, compare with the pre-rebuild record. Reapply a disabled preference through Joomla only when the site and sole owner match. Do not disable a shared site on behalf of another extension. For missing or changed mappings, recover from the verified pre-rebuild record on a copy and review the complete mapping before applying it. Without a trusted prior record, stop and obtain the original registration details. Never run the disposable CI fixtures on a customer site.
