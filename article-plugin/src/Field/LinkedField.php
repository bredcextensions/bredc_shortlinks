<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Plugin\Content\Bredcshortlinks\Field;

defined('_JEXEC') or die;

use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

final class LinkedField extends FormField
{
    protected $type = 'Linked';

    protected function getInput()
    {
        $id = (int) $this->form->getValue('id');
        $links = [];
        if ($id > 0) {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $user = Factory::getApplication()->getIdentity();
            $asset = 'com_content.article.' . $id;
            if (!$user->authorise('core.edit', $asset)
                && !($user->authorise('core.edit.own', $asset)
                    && (int) $db->setQuery('SELECT created_by FROM #__content WHERE id=' . $id)->loadResult() === (int) $user->id)) {
                return '';
            }
            $links = (new ArticleLinks($db))->linked($id);
        }
        if (!$links) {
            return Text::_('PLG_CONTENT_BREDCSHORTLINKS_EMPTY');
        }
        $html = '<ul class="list-unstyled">';
        foreach ($links as $link) {
            $html .= '<li class="mb-2 text-break"><strong>' . htmlspecialchars($link->alias, ENT_QUOTES)
                . '</strong> &rarr; ' . htmlspecialchars($link->destination, ENT_QUOTES);
            if ($link->published && !$link->blocked) {
                $html .= '<label class="d-block">' . Text::_('PLG_CONTENT_BREDCSHORTLINKS_TAG')
                    . '<input class="form-control form-control-sm" readonly value="{bredcshortlinks id '
                    . (int) $link->id . '}"></label>';
            } else {
                $html .= ' (' . Text::_('PLG_CONTENT_BREDCSHORTLINKS_INACTIVE') . ')';
            }
            $html .= '</li>';
        }
        return $html . '</ul>';
    }
}
