<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class com_bredcshortlinksInstallerScript
{
    public function postflight($type, $parent): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $sql = file_get_contents(JPATH_ADMINISTRATOR . '/components/com_bredcshortlinks/sql/install.sql');
        if (!$sql) {
            throw new RuntimeException('BREDC Shortlinks installation SQL missing.');
        }
        $db->setQuery($sql)->execute();
        $table = '#__bredcshortlinks_links';
        $columns = $db->getTableColumns($db->replacePrefix($table));
        foreach (['clicks' => 'BIGINT UNSIGNED', 'blocked' => 'TINYINT', 'deleted' => 'TINYINT'] as $name => $typeName) {
            if (!isset($columns[$name])) {
                $db->setQuery("ALTER TABLE $table ADD COLUMN $name $typeName NOT NULL DEFAULT 0")->execute();
            }
        }
        $db->setQuery('SELECT id, clicks, blocked, deleted, alias, destination, owner_id, published, created FROM #__bredcshortlinks_links WHERE 1=0')->loadObjectList();
        return true;
    }
}
