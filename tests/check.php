<?php
define('_JEXEC', 1);
require __DIR__ . '/../src/admin/src/LinkRules.php';

use Bredc\Component\Bredcshortlinks\Administrator\LinkRules;

foreach (['https://example.org/a?x=1&y=2#more', 'http://example.org'] as $url) {
    assert(LinkRules::validUrl($url));
}
foreach (['//example.org', 'javascript:void(0)', 'https://a:b@example.org',
    'https://example.org/%0A', 'https://example.org/?option=com_bredcshortlinks',
    'https://example.org/' . str_repeat('a', 2048)] as $url) {
    assert(!LinkRules::validUrl($url));
}
assert(LinkRules::validAlias('guide-2026'));
foreach (['', 'ab', '-bad', 'UPPER', 'a/b', str_repeat('a', 49)] as $code) {
    assert(!LinkRules::validAlias($code));
}
echo "Link rules passed\n";
