<?php
// SPDX-License-Identifier: GPL-2.0-or-later
defined('_JEXEC') or die;

use Bredc\Plugin\Content\Bredcshortlinks\Extension\Bredcshortlinks;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new Bredcshortlinks((array) PluginHelper::getPlugin('content', 'bredcshortlinks'));
            $plugin->setApplication(\Joomla\CMS\Factory::getApplication());
            $plugin->setDatabase($container->get(DatabaseInterface::class));
            return $plugin;
        });
    }
};
