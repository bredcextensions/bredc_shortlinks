# 0.3.0 promotion checklist after RC10

**Decision: hold public promotion.** Functional checks passed. A native update on the external delivery path lacked download URL data after successful discovery. A clean rerun passed. Resolve or mitigate this reliability issue before publishing. No stable release has been created.

The testing branch retires the standalone publisher. The replacement only rehearses the combined package and two feeds. Production still has the legacy workflow. Do not create a release under that workflow.

- [ ] Obtain separate approval for stable promotion, the frozen source commit and publication workflow. Review main against testing and exclude disposable fixtures and pre-release archives from release assets.
- [ ] Repeat package/release-dry-run.py from the frozen source. Compare both builds and all 45 files. Verify the proposed component and package XML files against the same ZIP and checksum. Archive the reviewed outputs privately.
- [x] Rehearse the candidate ZIP on isolated loopback HTTPS. Both mirror feeds delivered the identical ZIP. Tested interruption, retry, conflicting bytes and explicit upgrades from RC9 and RC10 with subsequent Joomla discovery. Production URLs were substituted only in the mirror XML and test database.
- [x] Native standalone 0.2.6 exact ZIP migration on dedicated and shared sites. Disabled discovery and manual opt-out preservation passed. See RC10 release notes for the mirror substitution.
- [x] Controlled transient and sustained discovery failures with download and installer counts. Post-migration checks passed for dedicated, disabled and shared registrations.
- [ ] Verify the delivery path before promotion. Simulate failure of the update detail request after discovery and confirm a clean stop without mutation. Verify the pinned remote feed and archive on independent clean runs before freezing release inputs.
- [ ] After approval, retire the old main publisher before tagging. Publish the immutable combined asset first and verify remote bytes. Verify package-updates.xml for pkg_bredcshortlinks (package/site) before updating updates.xml for com_bredcshortlinks (component/administrator). Confirm both public downloads independently.
- [ ] Check production catalogue, article, release notes and guide. Keep disabled registrations disabled. Reconcile shared and custom sites individually.
- [ ] On mismatch, halt and reinstate the prior approved feeds. Never overwrite a released asset. Site recovery requires its own coordinated pre-upgrade files and database backup.
