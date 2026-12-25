# RC1 upgrade and compatibility report

[Testing workflow](../.github/workflows/shortlinks-RC1.yml) · [Passing run](https://github.com/bredcextensions/bredc_shortlinks/actions/runs/51808735113) · [Exact ZIP](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/3016951d417c60558a290850a0a86c051f39c38c/dist/pkg_bredcshortlinks-0.3.0-RC1.zip)

Joomla 6.2.2 with MySQL on disposable Linux runners. Each row describes one verified combination.

| Starting point | PHP | Result |
| --- | --- | --- |
| Fresh | 8.3 | Passed |
| Standalone 0.2.6 | 8.4 | Passed |
| Combined beta 10 | 8.5 | Passed, including external update and rollback |

## External update

The runner compared the externally downloaded ZIP byte for byte with the checked-out archive and checked SHA-256. It installed directly and then restored the beta 10 files and database before a separate Joomla update. Only the runner registered the [RC feed](https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/5cd6708c3651b12acc1cf281e74885029eeafbe4/tests/staging/rc1.xml). Disabled registration and stable-only checks offered no RC. Selecting RC stability installed the exact candidate via Joomla UpdateModel. The plugin stayed disabled by choice. The article association and 17 clicks survived. The paired beta 10 snapshot restored the original feed and plugin state. RC1 then reinstalled successfully.

The staging guard uses a one-use candidate ID. These results cover a simulated migration and replay on the runner.

| Prior site | Component enabled | Candidate enabled |
| --- | --- | --- |
| Disabled | No | No |
| Shared | Yes | No |
| Custom URL | Yes | No |
| Candidate opted out | Yes | No |
| Dedicated official feed | No | Yes |

## Article changes in a subdirectory

Under /demo/ the existing article 9900 changed between nb-NO and en-GB via Joomla's article table. Both installed editor fields and the tag renderer retained link 505. The literal path remained unchanged. English and Norwegian routes with and without .html each redirected once, increasing clicks from 17 to 21.

An administrator test originally booted from the site directory and lost the subdirectory prefix. The corrected fixture uses the administrator entry directory and request path. The tested installer did not change.

## Review performance

Three on-demand checks of 25,000 generated articles with varying lengths, HTML, multilingual text, tags and unrelated links took 1,344.97, 1,335.40 and 1,337.22 ms. Each found exactly two expected references. These results describe one runner. They do not predict production latency.

## Distribution boundary

The installer retains the stable component update channel. No release, production registration or public documentation site was changed. Before stable publication verify the final stable ZIP, release URLs and migration ownership. Other Joomla versions, MariaDB and template overrides remain outside this matrix.
