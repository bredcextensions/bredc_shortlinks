<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Administrator\Controller;

defined('_JEXEC') or die;

use Bredc\Component\Bredcshortlinks\Administrator\UpdateSiteRebuild;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class DisplayController extends BaseController
{
    use \Bredc\Component\Bredcshortlinks\Administrator\Dashboard;

    public function display($cachable = false, $urlparams = [])
    {
        ToolbarHelper::title('BREDC Shortlinks');
        if ($this->app->getIdentity()->authorise('core.admin', 'com_bredcshortlinks')) {
            ToolbarHelper::preferences('com_bredcshortlinks');
        }
        $this->dashboard();
        return $this;
    }

    public function updates()
    {
        $service = new UpdateSiteRebuild();
        $preview = $service->preview();
        $review = bin2hex(random_bytes(16));
        $this->app->getSession()->set('bsl.updates.review', [
            'id'=>(int) $this->app->getIdentity()->id, 'key'=>$review,
            'revision'=>$preview['revision'], 'expires'=>time()+600,
        ]);
        ToolbarHelper::title('BREDC Shortlinks · ' . Text::_('COM_BREDCSHORTLINKS_SITES'));
        require JPATH_ADMINISTRATOR . '/components/com_bredcshortlinks/tmpl/links/updates.php';
        return $this;
    }

    public function recover()
    {
        if (!UpdateSiteRebuild::allowed() || $this->input->getMethod() !== 'POST'
            || !Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $session = $this->app->getSession();
        $expected = $session->get('bsl.updates.review');
        $post = $this->input->post;
        $url = Route::_('index.php?option=com_bredcshortlinks&task=display.updates', false);
        // A stale tab must not consume a newer review in another tab.
        $matches = $expected && hash_equals($expected['key'], $post->getString('review',''));
        if ($matches) {
            $session->set('bsl.updates.review', null);
        }
        if (!$matches || $expected['expires'] <= time()
            || $expected['id'] !== (int) $this->app->getIdentity()->id
            || $post->getInt('confirmed') !== 1) {
            $this->setRedirect($url, Text::_('COM_BREDCSHORTLINKS_REVIEW_AGAIN'), 'warning');
            return $this;
        }
        $prior = $this->app->getMessageQueue(true);
        try {
            (new UpdateSiteRebuild())->run($expected['revision']);
            $this->setRedirect($url, Text::_('COM_BREDCSHORTLINKS_REBUILT'), 'message');
        } catch (\Throwable $error) {
            $this->app->getMessageQueue(true);
            $this->setRedirect($url, Text::_('COM_BREDCSHORTLINKS_STOPPED'), 'error');
        } finally {
            foreach ($prior as $message) {
                $this->app->enqueueMessage($message['message'], $message['type']);
            }
        }
        return $this;
    }
}
