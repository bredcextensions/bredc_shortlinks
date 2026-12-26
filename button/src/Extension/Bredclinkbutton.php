<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Plugin\EditorsXtd\Bredclinkbutton\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;

final class Bredclinkbutton extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onEditorButtonsSetup' => 'setup'];
    }

    public function setup(EditorButtonsSetupEvent $event): void
    {
        $app = $this->getApplication();
        $user = $app->getIdentity();
        if ((!$app->isClient('administrator') && !$app->isClient('site'))
            || $app->getInput()->getCmd('option') !== 'com_content'
            || $event->getEditorId() !== 'jform_articletext'
            || in_array($this->_name, $event->getDisabledButtons(), true)
            || !$user->id || !$user->authorise('core.create', 'com_bredcshortlinks')
            || !ComponentHelper::isEnabled('com_bredcshortlinks')
            || !PluginHelper::isEnabled('content', 'bredcshortlinks')) {
            return;
        }
        // The authorised article field provides the action and its permitted link rows.
        $event->getButtonsRegistry()->add(new Button($this->_name, [
            'name' => $this->_type . '_' . $this->_name,
            'action' => 'bredc-insert-shortlink',
            'text' => 'BREDC Shortlinks',
            'icon' => 'link',
            'iconSVG' => '<svg viewBox="0 0 24 24" width="24" height="24"><path fill="none" stroke="currentColor" stroke-width="2" d="M9 15l6-6M8 12l-3 3a3 3 0 004 4l4-4M16 12l3-3a3 3 0 00-4-4l-4 4"/></svg>',
        ]));
    }
}
