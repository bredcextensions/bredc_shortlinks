<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Offline service tests only. SQLite emulates neither MySQL locks nor Joomla dispatch.
namespace Joomla\Database;

use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;

define('_JEXEC', 1);
interface DatabaseInterface {}
require __DIR__ . '/../src/admin/src/LinkRules.php';
require __DIR__ . '/../src/admin/src/LinkStore.php';
require __DIR__ . '/../article-plugin/src/ArticleLinks.php';

final class TestDatabase extends \SQLite3 implements DatabaseInterface
{
    private string $sql;
    public function setQuery($sql) {
        $this->sql = str_replace(['#__', ' FOR UPDATE', 'BINARY '], '', $sql);
        return $this;
    }
    public function quote($s) { return "'" . self::escapeString($s) . "'"; }
    public function loadResult() { return $this->querySingle($this->sql); }
    public function execute() { return $this->exec($this->sql); }
    public function loadObject() {
        $row = $this->querySingle($this->sql, true);
        return $row ? (object) $row : null;
    }
    public function loadObjectList($key) {
        $result = $this->query($this->sql);
        $items = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $items[$row[$key]] = (object) $row;
        }
        return $items;
    }
    public function insertObject($table, $row) {
        $fields = implode(',', array_keys((array) $row));
        $values = implode(',', array_map($this->quote(...), (array) $row));
        return $this->setQuery("INSERT INTO $table ($fields) VALUES ($values)")->execute();
    }
    public function insertid() { return $this->lastInsertRowID(); }
    public function transactionStart($nested) { $this->exec('BEGIN'); }
    public function transactionCommit($nested) { $this->exec('COMMIT'); }
    public function transactionRollback($nested) { $this->exec('ROLLBACK'); }
}

function check($ok, $label) {
    if (!$ok) {
        throw new \RuntimeException($label);
    }
    echo "PASS $label\n";
}

$db = new TestDatabase(':memory:');
$db->enableExceptions(true);
$db->exec('CREATE TABLE content(id INTEGER);
    INSERT INTO content VALUES (10),(11),(12);
    CREATE TABLE users(id INTEGER);
    INSERT INTO users VALUES (1),(2);
    CREATE TABLE bredcshortlinks_links(id INTEGER PRIMARY KEY, destination TEXT, alias TEXT UNIQUE,
        created TEXT, owner_id INTEGER, published INTEGER DEFAULT 1, blocked INTEGER DEFAULT 0,
        deleted INTEGER DEFAULT 0, clicks INTEGER DEFAULT 0);
    CREATE TABLE bredcshortlinks_articles(article_id INTEGER, link_id INTEGER, PRIMARY KEY(article_id,link_id));');
$links = new ArticleLinks($db);
$url = 'https://example.org/Page?q=1&b=2';
$rows = $links->destinations([['destination' => " $url "], ['destination' => $url, 'alias' => 'page'], []]);
check($rows === [$url => 'page'], 'duplicate rows collapse');
foreach ([[['destination' => 'bad']], [['destination' => $url, 'alias' => 'A']], array_fill(0, 21, [])] as $invalid) {
    try {
        $links->destinations($invalid);
        check(false, 'invalid input accepted');
    } catch (\InvalidArgumentException) {
        check(true, 'invalid row or limit rejected');
    }
}
$links->plan(0, 1, $rows);
check(!$db->querySingle('SELECT count(*) FROM bredcshortlinks_links'), 'validation writes nothing');
$links->save(10, 1, $rows);
$links->save(10, 1, $rows);
$links->save(10, 2, $rows);
$links->save(11, 1, [$url => '']);
check(array_keys($links->linked(10)) === [1] && array_keys($links->linked(11)) === [1]
    && $db->querySingle('SELECT count(*) FROM bredcshortlinks_links') === 1, 'resave, second editor and owner reuse');
$links->save(12, 2, [$url => '']);
check(array_keys($links->linked(12)) === [2], 'different owner outside article');
$tag = '{bredcshortlinks id 1}';
$route = fn($alias) => 'https://example.org/?go=' . $alias . '&x=1';
$render = fn($html) => ArticleLinks::render($html, $links->linked(10), $route);
check(str_contains($render($tag), 'href="https://example.org/?go=page&amp;x=1"')
    && !$links->linked(10)[1]->clicks, 'escaped link without click');
check(str_contains($render('{bredcshortlinks id 1 text="Visit BREDC"}'), '>Visit BREDC</a>'), 'anchor text');
check(str_contains($render('{bredcshortlinks id 1 text=&quot;Bjørn &amp; Co&quot;}'), '>Bjørn &amp; Co</a>'), 'encoded quotes');
check(str_contains($render('{bredcshortlinks id 1 text="&lt;b&gt;"}'), '>&lt;b&gt;</a>'), 'plain text only');
check($render('{bredcshortlinks id 2 text="Other"}') === '', 'scoped custom text');
$markup = '<a title="' . $tag . '">' . $tag . '</a><code>' . $tag . '</code>';
check($render($markup) === $markup && $render('{bredcshortlinks id 2}') === '', 'markup and unrelated ID');
foreach (['blocked=1', 'blocked=0,published=0'] as $update) {
    $db->exec("UPDATE bredcshortlinks_links SET $update WHERE id=1");
    $links->save(10, 1, $rows);
    check($render($tag) === '' && count($links->linked(10)) === 1, 'inactive remains inactive');
}
try {
    $links->plan(11, 1, ['https://example.org/other' => 'page']);
    check(false, 'collision accepted');
} catch (\InvalidArgumentException) {
    check(true, 'alias collision rejected');
}
$db->exec("CREATE TRIGGER fail BEFORE INSERT ON bredcshortlinks_articles WHEN NEW.link_id=4
    BEGIN SELECT RAISE(ABORT,'test failure'); END;");
try {
    $links->save(10, 1, ['https://example.org/a' => '', 'https://example.org/b' => '']);
} catch (\Exception $e) {
    check(str_contains($e->getMessage(), 'test failure'), 'second insert failed as expected');
}
check($db->querySingle('SELECT count(*) FROM bredcshortlinks_links') === 2
    && count($links->linked(10)) === 1, 'batch rollback');
$db->exec("UPDATE bredcshortlinks_links SET clicks=7 WHERE id=1");
$links->save(10, 1, [], [1, 2, 1]);
check(!$links->linked(10) && isset($links->linked(12)[2]), "unlink is article scoped");
check($links->linked(11)[1]->clicks === 7, "shared counter preserved");
$links->save(10, 1, $rows);
check($links->linked(10)[1]->clicks === 7, "reattach same ID and count");
$links->save(10, 1, $rows, [1]);
check(isset($links->linked(10)[1]), "explicit add takes precedence");
$links->detach(10);
check(!$links->linked(10) && count($links->linked(11)) === 1, 'article removal preserves shared link');
$db->exec('UPDATE bredcshortlinks_links SET deleted=1 WHERE id=1');
check(!$links->linked(11), 'deleted links excluded');
check(isset($links->linked(11, true)[1]), 'deleted association retained for editor warning');
$links->save(11, 1, [], [1]);
check(!$links->linked(11, true), 'deleted association can be unlinked');
