# Shortlinks 0.3.0 release checklist

## Prepare a candidate on testing

From the repository root, use a fresh output directory. All tools operate offline. They do not tag, publish or edit feed registrations.

```sh
python3 package/release-dry-run.py
python3 package/build-rc6.py candidate.zip --version 0.3.0
python3 package/verify-rc6.py candidate.zip 0.3.0
python3 package/build-rc6.py second.zip --version 0.3.0
cmp candidate.zip second.zip
```

- [ ] Pin the source revision, inspect changes since RC6, review all 44 paths in package/rc6-files.txt and reconcile any newly added source files. Record the SHA-256 and retain the verified artifact.
- [ ] Verify package and child versions, script, plugin preference, GPL notices and child names. Only the package should declare the new server. Reject RC descriptions, local test addresses or leftover component registration.
- [ ] Run the read-only-permission RC6 workflow. Check both HTTPS downloads and native Joomla discovery from standalone 0.2.6 and a package. Verify opt-outs, shared and custom sites, collision refusal, paired rollback, editor tests and language routes.
- [ ] Test the final production-shaped bytes at the intended delivery URLs before directing public clients there. Runner fixtures substitute endpoints. Their simulated 0.3.1 ZIP is never a release.
- [ ] Verify the operator procedure for a Joomla update-site rebuild. Record the feed URL, ownership, sharing and enabled status before any rebuild.

- [ ] Decide how administrators will invoke the opt-in service. The standard Joomla button remains outside coverage. Review [rebuild and recovery](REBUILD-RC6.md) before deployment.
- [ ] Confirm the proposed download URL in the dry run matches the intended asset URL. Never publish the loopback fixtures.

## Publication requires separate approval

- [ ] Replace or explicitly supersede the component-only 0.2.x publisher before tagging. Keep releases immutable. Stop if the proposed asset already exists with different bytes.
- [ ] Attach the verified combined archive as pkg_bredcshortlinks-0.3.0.zip and compare the externally downloaded bytes and checksum.
- [ ] Publish the package endpoint first. The package entry uses pkg_bredcshortlinks, package, site. Verify package-updates.xml and its download before changing updates.xml.
- [ ] Keep the original component endpoint for standalone installs. Its entry uses com_bredcshortlinks, component, administrator and points to the same combined ZIP. Both entries must use stable status, Joomla 6 targeting and the correct SHA-256.
- [ ] Verify a clean installation, standalone upgrade, RC upgrade and reinstall. Check counters, article associations, plugin opt-out, one active owner where appropriate, no repeated offer and correct front-end links.
- [ ] Publish the approved user guide and release notes only after verifying the release. Confirm the catalogue, article and update feed agree.

## Recovery

If discovery or checksums fail, stop promotion and restore the previous approved feed revisions. Do not overwrite an existing release. For a failed site upgrade, use its paired pre-upgrade files and database backup in a controlled recovery window. Restoring just the feed does not undo an installation. Never run test SQL against a live site.
