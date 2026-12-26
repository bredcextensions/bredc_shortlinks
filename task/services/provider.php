<?php
// SPDX-License-Identifier: GPL-2.0-or-later
defined('_JEXEC') or die;

use Bredc\Plugin\Task\Bredclinkcare\Extension\Bredclinkcare;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new Bredclinkcare((array) PluginHelper::getPlugin('task', 'bredclinkcare'));
            $plugin->setApplication(\Joomla\CMS\Factory::getApplication());
            return $plugin;
        });
    }
};
