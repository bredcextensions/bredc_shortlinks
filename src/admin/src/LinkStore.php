<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class LinkStore
{
    private const TABLE = '#__bredcshortlinks_links';
    public const PAGE_SIZE = 10;

    public function __construct(private DatabaseInterface $db) {}

    // Only the administrator controller may supply null for the owner.
    private function scope(?int $owner): string
    {
        return 'deleted = 0' . ($owner === null ? '' : ' AND owner_id = ' . $owner);
    }

    public function listing(?int $owner, string $search, int $page, string $usage = ''): array
    {
        $where = $this->scope($owner);
        if ($owner === null && in_array($usage, ['used', 'unused'], true)) {
            $where .= ($usage === 'unused' ? ' AND NOT' : ' AND') . ' EXISTS (
                SELECT 1 FROM #__bredcshortlinks_articles a JOIN #__content c ON c.id=a.article_id
                WHERE c.state<>-2 AND a.link_id=' . self::TABLE . '.id)';
        }
        if ($search !== '') {
            $needle = $this->db->quote($search);
            $where .= " AND (LOCATE($needle, alias) OR LOCATE($needle, destination))";
        }
        $from = ' FROM ' . self::TABLE . ' WHERE ' . $where;
        $count = (int) $this->db->setQuery('SELECT COUNT(*)' . $from)->loadResult();
        $pages = max(1, (int) ceil($count / self::PAGE_SIZE));
        $page = max(1, min($pages, $page));
        $select = 'SELECT *';
        if ($owner === null) {
            $select .= ', (SELECT u.username FROM #__users AS u WHERE u.id = '
                . self::TABLE . '.owner_id) AS owner_username';
        }
        $items = $this->db->setQuery($select . $from . ' ORDER BY id DESC',
            ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE)->loadObjectList();
        return [$items, $count, $page, $pages];
    }

    public function resolve(string $alias, bool $count): ?string
    {
        if (!LinkRules::validAlias($alias)) {
            return null;
        }
        $where = ' WHERE published = 1 AND blocked = 0 AND deleted = 0 AND alias = ' . $this->db->quote($alias);
        $url = $this->db->setQuery('SELECT destination FROM ' . self::TABLE . $where)->loadResult();
        if (!is_string($url) || !LinkRules::validUrl($url)) {
            return null;
        }
        if ($count) {
            $this->db->setQuery('UPDATE ' . self::TABLE . ' SET clicks = clicks + 1' . $where
                . ' AND destination = ' . $this->db->quote($url))->execute();
            if (!$this->db->getAffectedRows()) {
                return null;
            }
        }
        return $url;
    }

    public function change(?int $owner, int $id, string $operation, string $url): string
    {
        $where = ' WHERE id = ' . $id . ' AND ' . $this->scope($owner);
        if ($owner !== null) {
            $where .= ' AND blocked = 0';
        }
        $set = match ($operation) {
            'block' => $owner === null ? 'blocked = 1' : null,
            'unblock' => $owner === null ? 'blocked = 0' : null,
            'enable' => 'published = 1',
            'disable' => 'published = 0',
            'edit' => LinkRules::validUrl($url) ? 'destination = ' . $this->db->quote($url) : null,
            // Retain the alias to prevent a previously shared address being reassigned.
            'delete' => "deleted = 1, published = 0, destination = '', clicks = 0, owner_id = 0",
            default => null,
        };
        if (!$set || $id < 1) {
            return 'INVALID';
        }
        $this->db->setQuery('UPDATE ' . self::TABLE . ' SET ' . $set . $where)->execute();
        return $this->db->getAffectedRows() ? 'UPDATED' : 'UNCHANGED';
    }

    public function create(int $owner, string $url, string $custom): string
    {
        if ($owner < 1 || !LinkRules::validUrl($url) || ($custom !== '' && !LinkRules::validAlias($custom))) {
            return 'INVALID';
        }
        for ($i = 0; $i < 3; $i++) {
            $alias = $custom ?: bin2hex(random_bytes(4));
            $row = (object) ['owner_id' => $owner, 'alias' => $alias,
                'destination' => $url, 'created' => gmdate('Y-m-d H:i:s')];
            try {
                $this->db->insertObject(self::TABLE, $row);
                return 'SAVED';
            } catch (\RuntimeException $error) {
                if (!$this->db->setQuery('SELECT id FROM ' . self::TABLE
                    . ' WHERE alias = ' . $this->db->quote($alias))->loadResult()) {
                    throw new \RuntimeException('Shortlink write failed', 500);
                }
                if ($custom !== '') {
                    break;
                }
            }
        }
        return 'TAKEN';
    }
}
