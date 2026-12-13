<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Site\Controller;

defined('_JEXEC') or die;

use Bredc\Component\Bredcshortlinks\Administrator\Dashboard;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

final class DisplayController extends BaseController
{
    use Dashboard;

    public function display($cachable = false, $urlparams = [])
    {
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        if ($this->input->getCmd('view') === 'go') {
            $code = $this->input->get('code', '', 'raw');
            $url = is_string($code) ? $this->store()->resolve($code, $this->input->getMethod() === 'GET') : null;
            if ($url === null) {
                throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
            }
            $this->app->redirect($url, 302);
            return $this;
        }
        $this->dashboard();
        return $this;
    }
}
