<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Administrator\Controller;

defined('_JEXEC') or die;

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
}
