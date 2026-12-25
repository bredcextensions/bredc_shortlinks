# 0.3.0 promotion checklist after RC8

The testing branch retires the standalone publisher. The replacement only rehearses the combined package and two feeds. Production still has the legacy workflow. Do not create a release under that workflow.

- [ ] Obtain separate approval for stable promotion, the frozen source commit and publication workflow. Review main against testing and exclude disposable fixtures and pre-release archives from release assets.
- [ ] Repeat package/release-dry-run.py from the frozen source. Compare both builds and all 45 files. Verify the proposed component and package XML files against the same ZIP and checksum. Archive the reviewed outputs privately.
- [x] Rehearse the candidate ZIP on isolated loopback HTTPS. Both mirror feeds delivered the identical ZIP. Tested interruption, retry, conflicting bytes and explicit upgrades from RC7 and RC8 with subsequent Joomla discovery. Production URLs were substituted only in the mirror XML and test database.
- [ ] Before release, repeat with frozen inputs. Exercise native discovery and installation of the exact ZIP from standalone 0.2.6, plus disabled and shared registrations. Existing native migration tests use a separate fixture with a loopback manifest. Verify remote availability independently.
- [ ] After approval, retire the old main publisher before tagging. Publish the immutable combined asset first and verify remote bytes. Verify package-updates.xml for pkg_bredcshortlinks (package/site) before updating updates.xml for com_bredcshortlinks (component/administrator). Confirm both public downloads independently.
- [ ] Check production catalogue, article, release notes and guide. Keep disabled registrations disabled. Reconcile shared and custom sites individually.
- [ ] On mismatch, halt and reinstate the prior approved feeds. Never overwrite a released asset. Site recovery requires its own coordinated pre-upgrade files and database backup.
