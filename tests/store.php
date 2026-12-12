<?php
// Run with php -d zend.assertions=1 tests/store.php and ext-sqlite3.
namespace Joomla\Database;
use Bredc\Component\Bredcshortlinks\Administrator\LinkStore;
use SQLite3;

define('_JEXEC', 1);
require __DIR__ . '/../src/admin/src/LinkRules.php';
require __DIR__ . '/../src/admin/src/LinkStore.php';

interface DatabaseInterface {}
final class TestDb implements DatabaseInterface
{
    public SQLite3 $db;
    private string $sql;
    public function __construct()
    {
        $this->db = new SQLite3(':memory:');
        $this->db->enableExceptions(true);
        $this->db->createFunction('LOCATE', fn ($term, $value) => (int) str_contains($value, $term), 2);
        $this->db->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT); INSERT INTO users VALUES(7,'demo-user')");
        $this->db->exec('CREATE TABLE links (id INTEGER PRIMARY KEY, alias TEXT UNIQUE, owner_id INTEGER,
           destination TEXT, created TEXT, published INTEGER DEFAULT 1, clicks INTEGER DEFAULT 0,
           blocked INTEGER DEFAULT 0, deleted INTEGER DEFAULT 0)');
    }
    public function quote($s) { return "'" . SQLite3::escapeString($s) . "'"; }
    public function setQuery($sql, $offset = 0, $limit = 0)
    {
        $this->sql = str_replace(['#__bredcshortlinks_links', '#__users'], ['links', 'users'], $sql)
            . ($limit ? " LIMIT $limit OFFSET $offset" : '');
        return $this;
    }
    public function insertObject($table, $row)
    {
        $values = implode(',', array_map([$this, 'quote'], (array) $row));
        try {
            $this->db->exec("INSERT INTO links(owner_id,alias,destination,created) VALUES ($values)");
        } catch (\Exception $e) {
            throw new \RuntimeException($e->getMessage());
        }
    }
    public function execute() { $this->db->exec($this->sql); }
    public function getAffectedRows() { return $this->db->changes(); }
    public function loadResult() { return $this->db->querySingle($this->sql); }
    public function loadObjectList()
    {
        $rows = [];
        $result = $this->db->query($this->sql);
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $rows[] = (object) $row;
        }
        return $rows;
    }
}
if (ini_get('zend.assertions') !== '1') {
    throw new \RuntimeException('Enable assertions');
}
$store = new LinkStore(new TestDb());
$url = 'https://example.org/a?one=1&two=2#test';
assert($store->create(7, $url, 'sample') === 'SAVED');
assert($store->listing(null, '', 1)[0][0]->owner_username === 'demo-user');
assert(!property_exists($store->listing(7, '', 1)[0][0], 'owner_username'));
assert($store->resolve('sample', false) === $url);
assert($store->resolve('sample', true) === $url);
assert($store->listing(7, '', 1)[0][0]->clicks === 1);
assert($store->listing(8, '', 1)[1] === 0);
foreach (['disable','enable','edit','delete','block','unblock'] as $op) {
    assert($store->change(8, 1, $op, 'https://example.org/') !== 'UPDATED');
}
assert($store->change(7, 1, 'edit', 'javascript:test') === 'INVALID');
assert($store->change(7, 1, 'disable', '') === 'UPDATED');
assert($store->resolve('sample', true) === null);
assert($store->change(7, 1, 'enable', '') === 'UPDATED');
assert($store->change(7, 1, 'edit', 'https://example.org/b') === 'UPDATED');
assert($store->resolve('sample', true) === 'https://example.org/b');
assert($store->change(null, 1, 'block', '') === 'UPDATED');
assert($store->change(7, 1, 'unblock', '') === 'INVALID');
assert($store->change(7, 1, 'edit', $url) === 'UNCHANGED');
assert($store->resolve('sample', true) === null);
assert($store->change(null, 1, 'unblock', '') === 'UPDATED');
assert($store->change(7, 1, 'delete', '') === 'UPDATED');
assert($store->create(8, $url, 'sample') === 'TAKEN');
assert($store->resolve('sample', true) === null);
for ($i = 0; $i < 12; $i++) {
    assert($store->create(8, $url, '') === 'SAVED');
}
assert($store->listing(null, '', 1)[0][0]->owner_username === null);
assert(count($store->listing(null, 'example.org', 2)[0]) === 2);
assert($store->listing(null, "'%", 1)[1] === 0);
assert($store->listing(null, '', 99)[2] === 2);
echo "Store checks passed\n";
