<?php
// SPDX-License-Identifier: GPL-2.0-or-later
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class plgEditorsXtdBredclinkbuttonInstallerScript
{
    public function postflight($type, $parent): bool
    {
        // Joomla distinguishes installation of this child from package updates.
        if ($type === 'install') {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery("UPDATE #__extensions SET enabled=1 WHERE type='plugin'
                AND folder='editors-xtd' AND element='bredclinkbutton'")->execute();
        }
        return true;
    }
}
