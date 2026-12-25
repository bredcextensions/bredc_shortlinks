# BREDC Shortlinks 0.4.0-beta1

Testing branch only. Use the combined installer in dist. Verify with `sha256sum -c tests/beta040.sha256`. Stable channels remain on 0.3.1.

- Add optional titles, private descriptions and local start and end times. End is exclusive. The upcoming expiry indicator covers seven days.
- Settings default to eight generated characters, 3–48 for custom aliases, ten rows, twenty editor entries, unlimited creation, no expiry, 302 redirects and 404 for unavailable links. A 301 can remain cached after later changes.
- Separate allowed hosts and reserved aliases with commas. Each quota line is group ID, total and daily separated by colons. For example, 2:100:5 means 100 non-deleted links and five new ones per UTC day for group 2. Zero means all groups or no limit. The smallest positive limit applies across matching groups.
- Daily UTC statistics begin at upgrade. Lifetime totals carry over. Trend covers 30 days. Monthly average uses months with activity. Cleanup runs in batches on counted redirects. No visitor details are collected by this feature.
- Search by title, alias and destination. Administrators can also search usernames and filter by owner ID and article usage.
- In Shortlinks, find an eligible link you own, select it and save. Reopen to insert a labelled tag or URL. Place the cursor outside existing links. Preview repairs for disabled, unblocked links without a schedule. Undo before making other edits or saving.

The historical RC release tools are version specific. No production publication is part of the beta workflow.
