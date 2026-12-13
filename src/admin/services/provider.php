<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $namespace = '\\Bredc\\Component\\Bredcshortlinks';
        $container->registerServiceProvider(new MVCFactory($namespace));
        $container->registerServiceProvider(new \Joomla\CMS\Extension\Service\Provider\RouterFactory($namespace));
        $container->registerServiceProvider(new ComponentDispatcherFactory($namespace));
        $container->set(ComponentInterface::class, static function (Container $container) {
            $component = new class($container->get(ComponentDispatcherFactoryInterface::class)) extends MVCComponent implements \Joomla\CMS\Component\Router\RouterServiceInterface {
                use \Joomla\CMS\Component\Router\RouterServiceTrait;
            };
            $component->setMVCFactory($container->get(MVCFactoryInterface::class));
            $component->setRouterFactory($container->get(\Joomla\CMS\Component\Router\RouterFactoryInterface::class));
            return $component;
        });
    }
};
