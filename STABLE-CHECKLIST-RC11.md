# 0.3.0 promotion checklist after RC11

**Decision — ready for controlled 0.3.0 promotion review.** RC11 closes the planned verification work. No further candidate is recommended for unchanged inputs. Public release still requires approval and replacement of the legacy publisher. Recheck delivery immediately before promotion. Stop if any remote bytes differ or the feed is unavailable.

The testing branch retires the standalone publisher. The replacement only rehearses the combined package and two feeds. Production still has the legacy workflow. Do not create a release under that workflow.

- [ ] Obtain separate approval for stable promotion, the frozen source commit and publication workflow. Review main against testing and exclude disposable fixtures and pre-release archives from release assets.
- [ ] Repeat package/release-dry-run.py from the frozen source. Compare both builds and all 45 files. Verify the proposed component and package XML files against the same ZIP and checksum. Archive the reviewed outputs privately.
- [x] Rehearse the candidate ZIP on isolated loopback HTTPS. Both mirror feeds delivered the identical ZIP. Tested interruption, retry, conflicting bytes and explicit upgrades from RC10 and RC11 with subsequent Joomla discovery. Production URLs were substituted only in the mirror XML and test database.
- [x] Native standalone 0.2.6 exact ZIP migration on dedicated and shared sites. Disabled discovery and manual opt-out preservation passed. See RC11 release notes for the mirror substitution.
- [x] Controlled transient and sustained discovery failures with download and installer counts. Post-migration checks passed for dedicated, disabled and shared registrations.
- [x] Component and package detail outages halted before download. Monitored installation state was unchanged and explicit recovery completed once. Three clean runners verified both XML requests and the ZIP without retries.
- [ ] After approval, retire the old main publisher before tagging. Publish the immutable combined asset first and verify remote bytes. Verify package-updates.xml for pkg_bredcshortlinks (package/site) before updating updates.xml for com_bredcshortlinks (component/administrator). Confirm both public downloads independently.
- [ ] Check production catalogue, article, release notes and guide. Keep disabled registrations disabled. Reconcile shared and custom sites individually.
- [ ] On mismatch, halt and reinstate the prior approved feeds. Never overwrite a released asset. Site recovery requires its own coordinated pre-upgrade files and database backup.
