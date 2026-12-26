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

    private function queryParts(?int $owner, string $search, string $usage, array $filters): array
    {
        $where = $this->scope($owner);
        $state = Policy::STATE;
        if (!empty($filters['status'])) $where .= " AND ($state)=".$this->db->quote($filters['status']);
        if ($owner === null && !empty($filters['owner'])) $where .= ' AND owner_id='.(int)$filters['owner'];
        if (!empty($filters['zero'])) $where .= ' AND clicks=0';
        if (!empty($filters['date'])) $where .= ' AND DATE(created)='.$this->db->quote($filters['date']);
        if (!empty($filters['domain'])) $where .= " AND SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(destination,'//',-1),'/',1),':',1),'?',1),'#',1)=".$this->db->quote($filters['domain']);
        $order = ['title'=>'title, id DESC','clicks'=>'clicks DESC, id DESC','alias'=>'alias','expiry'=>'ends_at IS NULL, ends_at, id DESC','created'=>'created DESC, id DESC'][$filters['sort'] ?? ''] ?? 'id DESC';
        if ($owner === null && in_array($usage, ['used', 'unused'], true)) {
            $where .= ($usage === 'unused' ? ' AND NOT' : ' AND') . ' EXISTS (
                SELECT 1 FROM #__bredcshortlinks_articles a JOIN #__content c ON c.id=a.article_id
                WHERE c.state<>-2 AND a.link_id=' . self::TABLE . '.id)';
        }
        if ($search !== '') {
            $needle = $this->db->quote($search);
            $where .= " AND (LOCATE($needle, alias) OR LOCATE($needle, destination) OR LOCATE($needle,title)"
                . ($owner === null ? " OR owner_id IN (SELECT id FROM #__users WHERE LOCATE($needle, username))" : '') . ')';
        }
        $from = ' FROM ' . self::TABLE . ' WHERE ' . $where;
        return [$from, $order];
    }

    public function exportRows(?int $owner, string $search, string $usage, array $filters): iterable
    {
        [$from,$order] = $this->queryParts($owner,$search,$usage,$filters);
        $columns = 'id, title, alias, destination, published, blocked, clicks, created, starts_at, ends_at, last_click';
        if ($owner === null) $columns .= ', owner_id';
        $this->db->setQuery('SELECT '.$columns.', ('.Policy::STATE.') AS link_state'.$from.' ORDER BY '.$order);
        yield from $this->db->getIterator();
    }

    public function listing(?int $owner, string $search, int $page, string $usage = '', array $filters = []): array
    {
        [$from,$order] = $this->queryParts($owner,$search,$usage,$filters);
        $state = Policy::STATE;
        $size = max(1,min(100,(int)Policy::option('page_size',10)));
        $count = (int) $this->db->setQuery('SELECT COUNT(*)' . $from)->loadResult();
        $pages = max(1, (int) ceil($count / $size));
        $page = max(1, min($pages, $page));
        $select = "SELECT *, ($state) AS link_state";
        if ($owner === null) {
            $select .= ', (SELECT u.username FROM #__users AS u WHERE u.id = '
                . self::TABLE . '.owner_id) AS owner_username';
        }
        $items = $this->db->setQuery($select . $from . " ORDER BY $order",
            ($page - 1) * $size, $size)->loadObjectList();
        if ($items) {
            $ids = implode(',', array_map('intval', array_column($items,'id')));
            $days = $this->db->setQuery("SELECT link_id,DATEDIFF(UTC_DATE(),day_utc) age,hits FROM #__bredcshortlinks_daily
                WHERE link_id IN ($ids) AND day_utc>UTC_DATE()-INTERVAL 30 DAY")->loadObjectList();
            $stats = [];
            foreach ($days as $day) $stats[$day->link_id][$day->age] = (int)$day->hits;
            $months = $this->db->setQuery("SELECT link_id,DATE_FORMAT(day_utc,'%Y-%m') period_key,
                SUM(hits) total FROM #__bredcshortlinks_daily WHERE link_id IN ($ids)
                AND day_utc>UTC_DATE()-INTERVAL ".max(30,min(3650,(int)Policy::option('history',365)))." DAY
                GROUP BY link_id,DATE_FORMAT(day_utc,'%Y-%m') ORDER BY period_key DESC")->loadObjectList();
            $monthly = [];
            foreach ($months as $month) $monthly[$month->link_id][$month->period_key]=(int)$month->total;
            foreach ($items as $item) {
                $item->days = ($stats[$item->id] ?? []) + array_fill(0,30,0);
                $item->months = $monthly[$item->id] ?? [];
            }
        }
        return [$items, $count, $page, $pages];
    }

    public function resolve(string $alias, bool $count): ?string
    {
        if (!LinkRules::validAlias($alias)) {
            return null;
        }
        $db = $this->db;
        $where = ' WHERE published=1 AND blocked=0 AND deleted=0 AND (starts_at IS NULL OR starts_at<=UTC_TIMESTAMP())
            AND (ends_at IS NULL OR ends_at>UTC_TIMESTAMP()) AND alias='.$db->quote($alias);
        if ($count) $db->transactionStart(true);
        try {
            $row = $db->setQuery('SELECT id,destination FROM '.self::TABLE.$where.($count?' FOR UPDATE':''))->loadObject();
            $url = $row && LinkRules::validUrl($row->destination) ? $row->destination : null;
            if ($url && $count) {
                $id = (int)$row->id;
                $db->setQuery('UPDATE '.self::TABLE." SET clicks=clicks+1,last_click=UTC_TIMESTAMP() WHERE id=$id")->execute();
                $db->setQuery("INSERT INTO #__bredcshortlinks_daily (link_id,day_utc,hits)
                    SELECT id,DATE(last_click),1 FROM #__bredcshortlinks_links WHERE id=$id
                    ON DUPLICATE KEY UPDATE hits=hits+1")->execute();
                $keep = max(30,min(3650,(int)Policy::option('history',365)));
                $db->setQuery("DELETE FROM #__bredcshortlinks_daily WHERE day_utc<=UTC_DATE()-INTERVAL $keep DAY LIMIT 500")->execute();
            }
            if ($count) $db->transactionCommit(true);
            return $url;
        } catch (\Throwable $error) {
            if ($count) $db->transactionRollback(true);
            throw $error;
        }
    }

    public function expiring(?int $owner): array
    {
        $days = (int)Policy::option('expiry_notice',0);
        if (!in_array($days,[1,3,7,14,30],true)) return [];
        return $this->db->setQuery('SELECT alias,ends_at FROM '.self::TABLE.' WHERE '.$this->scope($owner)
            ." AND published=1 AND blocked=0 AND ends_at>UTC_TIMESTAMP()
            AND ends_at<=UTC_TIMESTAMP()+INTERVAL $days DAY AND (starts_at IS NULL OR starts_at<=UTC_TIMESTAMP())
            ORDER BY ends_at,id",0,11)->loadObjectList();
    }

    public function trashPage(?int $owner, int $before): array
    {
        $where = "deleted=1 AND owner_id>0 AND destination<>''";
        if ($owner !== null) $where .= " AND owner_id=$owner AND blocked=0";
        if ($before > 0) $where .= " AND id<$before";
        return $this->db->setQuery('SELECT id,alias,edit_revision FROM '.self::TABLE
            ." WHERE $where ORDER BY id DESC",0,21)->loadObjectList();
    }

    public function recycle(?int $owner, int $id, int $revision, bool $restore): string
    {
        if ($id < 1 || $revision < 0) return 'INVALID';
        $db = $this->db;
        $where = " WHERE id=$id AND edit_revision=$revision AND deleted=".(int)$restore
            ." AND owner_id>0 AND destination<>''";
        if ($owner !== null) $where .= " AND owner_id=$owner AND blocked=0";
        $db->transactionStart(true);
        try {
            $result = 'UNCHANGED';
            $row = $db->setQuery('SELECT owner_id,destination FROM '.self::TABLE.$where.' FOR UPDATE')->loadObject();
            if ($row && $restore) {
                $uid = (int)$row->owner_id;
                $exists = $db->setQuery("SELECT id FROM #__users WHERE id=$uid FOR UPDATE")->loadResult();
                $groups = $exists ? \Joomla\CMS\Factory::getContainer()->get(\Joomla\CMS\User\UserFactoryInterface::class)
                    ->loadUserById($uid)->getAuthorisedGroups() : [];
                if (!$exists || !Policy::allowed($row->destination) || !Policy::capacity($db,$uid,$groups)) {
                    $row = null;
                    $result = 'RESTORE_DENIED';
                }
            }
            if ($row) {
                $db->setQuery('UPDATE '.self::TABLE.' SET published=0,deleted='.(int)!$restore
                    .',edit_revision=edit_revision+1'.$where)->execute();
                if ($db->getAffectedRows() === 1) $result = 'UPDATED';
            }
            $db->transactionCommit(true);
            return $result;
        } catch (\Throwable $error) {
            $db->transactionRollback(true);
            throw $error;
        }
    }

    public function change(?int $owner, int $id, string $operation, string $url, array $meta=[]): string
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
            'edit' => Policy::allowed($url) ? 'destination = ' . $this->db->quote($url) : null,
            // Retain the alias to prevent a previously shared address being reassigned.
            default => null,
        };
        if ($set && $operation === 'edit') {
            foreach (['title','description','starts_at','ends_at'] as $key) {
                if (array_key_exists($key,$meta)) $set .= ", $key=".($meta[$key] === null ? 'NULL' : $this->db->quote($meta[$key]));
            }
        }
        if (!$set || $id < 1) {
            return 'INVALID';
        }
        $set .= ', edit_revision=edit_revision+1';
        $this->db->setQuery('UPDATE ' . self::TABLE . ' SET ' . $set . $where)->execute();
        return $this->db->getAffectedRows() ? 'UPDATED' : 'UNCHANGED';
    }

    public function create(int $owner, string $url, string $custom, array $meta=[]): string
    {
        $db = $this->db;
        $db->transactionStart(true);
        try {
            $result = 'INVALID';
            if ($db->setQuery("SELECT id FROM #__users WHERE id=$owner FOR UPDATE")->loadResult()
                && Policy::capacity($db,$owner) && Policy::allowed($url)) {
                $result = $this->insert($owner,$url,$custom,$meta);
            }
            $db->transactionCommit(true);
            return $result;
        } catch (\Throwable $e) {
            $db->transactionRollback(true);
            throw $e;
        }
    }

    private function insert(int $owner,string $url,string $custom,array $meta): string
    {
        if ($owner < 1 || !LinkRules::validUrl($url) || ($custom !== '' && !LinkRules::validAlias($custom))) {
            return 'INVALID';
        }
        for ($i = 0; $i < 3; $i++) {
            $length = max(3,min(48,(int)Policy::option('generated',8)));
            $alias = $custom ?: substr(bin2hex(random_bytes(24)),0,$length);
            if (in_array($alias,Policy::words('reserved'),true)) continue;
            $row = (object) ['owner_id' => $owner, 'alias' => $alias,
                'destination' => $url, 'created' => gmdate('Y-m-d H:i:s'), ...array_intersect_key($meta,array_flip(['title','description','starts_at','ends_at']))];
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
