<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterBase;

final class Router extends RouterBase
{
    public function build(&$query)
    {
        $item = isset($query['Itemid']) ? $this->menu->getItem($query['Itemid']) : null;
        if (($item->query['view'] ?? '') === 'go' && isset($query['code'])) {
            $alias = $query['code'];
            unset($query['code'], $query['view']);
            return [$alias];
        }
        return [];
    }

    public function parse(&$segments)
    {
        if (count($segments) === 1 && ($this->menu->getActive()->query['view'] ?? '') === 'go') {
            return ['view' => 'go', 'code' => array_shift($segments)];
        }
        return [];
    }
}
