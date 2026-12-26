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
        $expiring = $this->store()->expiring($owner);
        $before = max(0,$this->input->getInt('trash_before'));
        $trash = $canDelete ? $this->store()->trashPage($owner,$before) : [];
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
        $context = $this->batchContext();
        $undo = $context['undo'] ?? null;
        $results = $context['results'] ?? [];
        $lastAction = $context['operation'] ?? '';
        unset($context['results'],$context['operation']);
        $pageKey = bin2hex(random_bytes(16));
        $context['pages'][$pageKey] = [
            'expires'=>time()+1800, 'query'=>$search, 'usage'=>$filter, 'filters'=>$filters,
            'suffix'=>$extra.'&q='.rawurlencode($search).'&bsl_usage='.$filter.'&p='.$page,
            'versions'=>array_map('intval', array_column($items,'edit_revision','id')),
        ];
        $context['pages']=array_slice($context['pages'],-8,null,true);
        $this->app->getSession()->set($this->batchKey(),$context);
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
        $wa->registerAndUseStyle('bredc.dashboard', Uri::root() . 'media/com_bredcshortlinks/dashboard.css?v=040rc1');
        $wa->registerAndUseScript('bredc.qr', Uri::root() . 'media/com_bredcshortlinks/qrcode.js', [], ['defer' => true]);
        $wa->registerAndUseScript('bredc.dashboard', Uri::root() . 'media/com_bredcshortlinks/dashboard.js?v=040rc1', [],
            ['defer' => true], ['bredc.qr']);
        require JPATH_ADMINISTRATOR . '/components/com_bredcshortlinks/tmpl/links/default.php';
    }

    private function batchKey(): string
    {
        return 'bsl.batch.'.($this->app->isClient('administrator')?'admin':'site').'.'.(int)$this->app->getIdentity()->id;
    }

    private function batchContext(): array
    {
        $data = $this->app->getSession()->get($this->batchKey(), []);
        foreach ($data['pages'] ?? [] as $key=>$record) {
            if ($record['expires'] <= time()) unset($data['pages'][$key]);
        }
        if (($data['undo']['expires'] ?? 0) <= time()) unset($data['undo']);
        return $data;
    }

    public function batch(): void
    {
        $owner = $this->scope();
        $this->checkToken('post');
        $post = $this->input->post;
        $session = $this->app->getSession();
        $context = $this->batchContext();
        $key = $post->getCmd('pageKey','');
        $page = $context['pages'][$key] ?? null;
        $intent = $post->getCmd('intent','');
        $return = Route::_($this->baseUrl().($page['suffix'] ?? ''), false);
        if (!$page) {
            $this->setRedirect($return, Text::_('COM_BREDCSHORTLINKS_BATCH_EXPIRED'),'warning');
            return;
        }
        if ($intent === 'export') {
            $rows = $this->store()->exportRows($owner,$page['query'],$page['usage'],$page['filters']);
            $stream = fopen('php://temp/maxmemory:2097152','w+b');
            Batch::csv($stream,$rows,$owner===null,fn($alias)=>$this->shortUrl($alias));
            rewind($stream);
            $this->app->setHeader('Content-Type','text/csv; charset=UTF-8',true);
            $this->app->setHeader('Content-Disposition','attachment; filename="shortlinks-'.gmdate('Y-m-d').'.csv"',true);
            $this->app->setHeader('Cache-Control','private, no-store',true);
            $this->app->sendHeaders();
            fpassthru($stream);
            fclose($stream);
            $this->app->close();
            return;
        }
        $undo = $intent === 'undo';
        if ($undo) {
            $prior = $context['undo'] ?? null;
            if (!$prior || !hash_equals($prior['key'],$post->getCmd('undoKey',''))) {
                $this->setRedirect($return,Text::_('COM_BREDCSHORTLINKS_BATCH_EXPIRED'),'warning');
                return;
            }
            $operation=$prior['operation'];
            $versions=$prior['versions'];
            unset($context['undo']);
        } else {
            $operation=$post->getCmd('bulkAction','');
            $ids=$post->get('selected',[],'array');
            if ($intent!=='apply' || !in_array($operation,['enable','disable','block','unblock'],true)
                || !$ids || count($ids)>100 || !array_is_list($ids)) {
                $this->setRedirect($return,Text::_('COM_BREDCSHORTLINKS_BATCH_SELECT'),'warning');
                return;
            }
            $versions=[];
            foreach ($ids as $id) {
                if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id<1) {
                    throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
                }
                $versions[(int)$id]=$page['versions'][(int)$id] ?? -1;
            }
        }
        unset($context['pages'][$key]);
        $session->set($this->batchKey(),$context);
        $batch = new Batch(Factory::getContainer()->get(DatabaseInterface::class));
        [$results,$changes,$inverse]=$batch->apply($this->app->getIdentity(),$owner===null,$operation,$versions);
        if (!$undo && $changes) {
            $context['undo']=['key'=>bin2hex(random_bytes(16)), 'expires'=>time()+600,
                'operation'=>$inverse, 'versions'=>$changes];
        }
        $context['results']=$results;
        $context['operation']=$operation;
        $session->set($this->batchKey(),$context);
        $this->setRedirect($return);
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
            $recycle = in_array($operation,['delete','restore'],true);
            $permission = $recycle ? 'core.delete' : 'core.edit.own';
            if ($owner !== null && !$this->app->getIdentity()->authorise($permission, self::COMPONENT)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            if ($operation === 'delete' && $post->getInt('confirm') !== 1) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $id = $post->getInt('id');
            $message = $recycle
                ? $this->store()->recycle($owner,$id,$post->getInt('revision',-1),$operation==='restore')
                : $this->store()->change($owner,$id,$operation,$url,$meta);
            if ($recycle && $message === 'UPDATED') {
                try {
                    $model = $this->app->bootComponent('com_actionlogs')->getMVCFactory()
                        ->createModel('Actionlog','Administrator',['ignore_request'=>true]);
                    $user = $this->app->getIdentity();
                    $model->addLog([['id'=>$id,'username'=>$user->username,'userid'=>(int)$user->id]],
                        'COM_BREDCSHORTLINKS_LOG_'.strtoupper($operation),self::COMPONENT,(int)$user->id);
                } catch (\Throwable $error) {
                    $this->app->enqueueMessage(Text::_('COM_BREDCSHORTLINKS_LOG_FAILED'),'warning');
                }
            }
        }
        $params = $operation === 'create' ? '' : '&p=' . $post->getInt('p', 1) . '&q=' . rawurlencode($post->getString('q', ''));
        if ($owner === null) {
            $params .= '&bsl_usage=' . rawurlencode($post->getCmd('bsl_usage', ''));
        }
        $this->setRedirect(Route::_($this->baseUrl() . $params, false), Text::_('COM_BREDCSHORTLINKS_' . $message),
            in_array($message, ['UPDATED', 'SAVED'], true) ? 'message' : 'warning');
    }
}
