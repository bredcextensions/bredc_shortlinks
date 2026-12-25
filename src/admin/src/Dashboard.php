<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

trait Dashboard
{
    private const COMPONENT = 'com_bredcshortlinks';

    private function store(): LinkStore
    {
        return new LinkStore(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function scope(): ?int
    {
        $user = $this->app->getIdentity();
        $admin = $this->app->isClient('administrator');
        if ($user->guest || !$user->id || !$user->authorise($admin ? 'core.admin' : 'core.create', self::COMPONENT)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        return $admin ? null : (int) $user->id;
    }

    private function baseUrl(): string
    {
        return 'index.php?option=' . self::COMPONENT . ($this->app->isClient('administrator')
            ? '' : '&view=links&Itemid=' . $this->input->getInt('Itemid'));
    }

    private function shortUrl(string $alias): string
    {
        $items = $this->app->getMenu('site')->getItems('component', self::COMPONENT) ?: [];
        // Prefer the current content language and fall back to a shared menu.
        if ($items && method_exists($this->app, 'getLanguage')) {
            $tag = $this->app->getLanguage()->getTag();
            $rank = static fn ($item) => match ($item->language ?? '*') {
                $tag => 0, '*' => 1, default => 2,
            };
            usort($items, static fn ($a, $b) => $rank($a) <=> $rank($b));
        }
        foreach ($items as $item) {
            if (($item->query['view'] ?? '') === 'go' && (int) $item->access === 1) {
                return Route::link('site', 'index.php?option=' . self::COMPONENT . '&view=go&Itemid='
                    . (int) $item->id . '&code=' . $alias, false, 0, true);
            }
        }
        return Uri::root() . 'index.php?option=' . self::COMPONENT . '&view=go&code=' . $alias;
    }

    private function dashboard(): void
    {
        $owner = $this->scope();
        $admin = $owner === null;
        $user = $this->app->getIdentity();
        $canEdit = $admin || $user->authorise('core.edit.own', self::COMPONENT);
        $canDelete = $admin || $user->authorise('core.delete', self::COMPONENT);
        $search = trim($this->input->getString('q', ''));
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $hasUsage = $admin && in_array($db->replacePrefix('#__bredcshortlinks_articles'), $db->getTableList(), true);
        $filter = $hasUsage ? $this->input->getCmd('bsl_usage', '') : '';
        if (!in_array($filter, ['used', 'unused'], true)) {
            $filter = '';
        }
        $filters = [];
        foreach (['status','sort','owner','zero','date','domain'] as $key) {
            $filters[$key] = trim($this->input->getString('bsl_'.$key,''));
        }
        $extra = http_build_query(array_filter($filters), '', '&');
        $extra = $extra ? '&bsl_'.str_replace('&','&bsl_',$extra) : '';
        [$items, $total, $page, $pages] = $this->store()->listing($owner, $search, $this->input->getInt('p', 1), $filter, $filters);
        // Fetch the current page's article associations in one query, only in administrator.
        $review = $hasUsage && $canDelete ? $this->input->getInt('bsl_review', 0) : 0;
        $usage = $seen = $pasted = [];
        $usageCounts = [];
        if ($hasUsage && $items) {
            $ids = implode(',', array_map('intval', array_column($items, 'id')));
            $articles = $db->setQuery('SELECT a.link_id,c.id,c.title FROM #__bredcshortlinks_articles a
                JOIN #__content c ON c.id=a.article_id WHERE c.state<>-2 AND a.link_id IN (' . $ids . ')
                ORDER BY c.title,c.id')->loadObjectList();
            foreach ($articles as $article) {
                $seen[$article->link_id][$article->id] = true;
                $usageCounts[$article->link_id] = ($usageCounts[$article->link_id] ?? 0) + 1;
                if ($user->authorise('core.edit', 'com_content.article.' . $article->id)) {
                    $usage[$article->link_id][] = $article;
                }
            }
            // Review only the requested visible link. Normal listing never reads article bodies.
            foreach ($items as $item) {
                if ((int) $item->id !== $review) continue;
                $routes = [$this->shortUrl($item->alias)];
                foreach ($this->app->getMenu('site')->getItems('component', self::COMPONENT) ?: [] as $menu) {
                    if (($menu->query['view'] ?? '') !== 'go' || (int) $menu->access !== 1) continue;
                    $lang = $menu->language ?? '*';
                    $routes[] = Route::link('site', 'index.php?option=' . self::COMPONENT . '&view=go&Itemid='
                        . (int) $menu->id . '&code=' . $item->alias . ($lang === '*' ? '' : '&lang=' . rawurlencode($lang)), false, 0, true);
                }
                $pasted[$review] = PastedReferences::count($db, $item->alias, array_unique($routes), $review, $seen[$review] ?? [], Uri::root(true));
            }
        }
        $base = $this->baseUrl();
        $action = Uri::base() . $base;
        $wa = $this->app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('bredc.dashboard', Uri::root() . 'media/com_bredcshortlinks/dashboard.css?v=0401');
        $wa->registerAndUseScript('bredc.qr', Uri::root() . 'media/com_bredcshortlinks/qrcode.js', [], ['defer' => true]);
        $wa->registerAndUseScript('bredc.dashboard', Uri::root() . 'media/com_bredcshortlinks/dashboard.js?v=10', [],
            ['defer' => true], ['bredc.qr']);
        require JPATH_ADMINISTRATOR . '/components/com_bredcshortlinks/tmpl/links/default.php';
    }

    public function save(): void
    {
        $owner = $this->scope();
        $this->checkToken('post');
        $post = $this->input->post;
        $operation = $post->getCmd('operation', 'create');
        $url = trim($post->getString('destination', ''));
        try {
            $meta = in_array($operation,['create','edit'],true) ? Policy::metadata($post) : [];
        } catch (\InvalidArgumentException) {
            $this->setRedirect(Route::_($this->baseUrl(),false),Text::_('COM_BREDCSHORTLINKS_INVALID'),'warning');
            return;
        }
        if ($operation === 'create' && $owner !== null) {
            $message = $this->store()->create($owner, $url, trim($post->getString('alias', '')), $meta);
        } else {
            $permission = $operation === 'delete' ? 'core.delete' : 'core.edit.own';
            if ($owner !== null && !$this->app->getIdentity()->authorise($permission, self::COMPONENT)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            if ($operation === 'delete' && $post->getInt('confirm') !== 1) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $message = $this->store()->change($owner, $post->getInt('id'), $operation, $url, $meta);
        }
        $params = $operation === 'create' ? '' : '&p=' . $post->getInt('p', 1) . '&q=' . rawurlencode($post->getString('q', ''));
        if ($owner === null) {
            $params .= '&bsl_usage=' . rawurlencode($post->getCmd('bsl_usage', ''));
        }
        $this->setRedirect(Route::_($this->baseUrl() . $params, false), Text::_('COM_BREDCSHORTLINKS_' . $message),
            in_array($message, ['UPDATED', 'SAVED'], true) ? 'message' : 'warning');
    }
}
