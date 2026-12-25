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
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'plg_content_bredcshortlinks.editor', 'plg_content_bredcshortlinks/editor.js',
            ['version' => '0.3.0-beta6.2'], ['type' => 'module'], ['editors']
        );
        $label = static fn(string $key) => htmlspecialchars(Text::_('PLG_CONTENT_BREDCSHORTLINKS_' . $key), ENT_QUOTES);
        $html = '<div data-bredc-editor><button type="button" class="btn btn-sm btn-secondary" data-scan>'
            . $label('SCAN') . '</button><div class="my-2 text-break" data-found data-empty="' . $label('NONE')
            . '" data-help="' . $label('SELECT') . '" data-error="' . $label('SCAN_ERROR') . '"></div>';
        if (!$links) {
            return $html . $label('EMPTY') . '</div>';
        }
        $html .= '<ul class="list-unstyled">';
        foreach ($links as $link) {
            $html .= '<li class="mb-2 text-break" data-linked-url="' . htmlspecialchars($link->destination, ENT_QUOTES) . '"><strong>' . htmlspecialchars($link->alias, ENT_QUOTES)
                . '</strong> &rarr; ' . htmlspecialchars($link->destination, ENT_QUOTES);
            $html .= '<div class="small fw-bold">' . $label('CLICKS') . ' · ' . (int) $link->clicks . '</div>';
            if ($link->published && !$link->blocked) {
                $short = ArticleLinks::shortUrl(Factory::getApplication(), $link->alias);
                $html .= '<label class="d-block">' . $label('ANCHOR')
                    . '<input class="form-control form-control-sm" data-anchor maxlength="120"></label>';
                $html .= '<label class="d-block">' . Text::_('PLG_CONTENT_BREDCSHORTLINKS_TAG')
                    . '<input class="form-control form-control-sm" readonly data-link-id="' . (int) $link->id
                    . '" data-short-url="' . htmlspecialchars($short, ENT_QUOTES) . '" value="{bredcshortlinks id '
                    . (int) $link->id . '}"></label>';
            } else {
                $html .= ' (' . Text::_('PLG_CONTENT_BREDCSHORTLINKS_INACTIVE') . ')';
            }
            $html .= '<div class="d-flex flex-wrap align-items-center gap-2 mt-1">';
            if ($link->published && !$link->blocked) {
                foreach (['COPY', 'INSERT', 'INSERT_URL'] as $action) {
                    $html .= '<button type="button" class="btn btn-sm btn-secondary" data-tag-action="' . $action
                        . '" data-success="' . $label($action . '_OK') . '" data-failure="' . $label('MANUAL')
                        . '">' . $label($action) . '</button>';
                }
            }
            $html .= '<label class="m-0"><input type="checkbox" name="' . htmlspecialchars($this->name, ENT_QUOTES)
                . '[]" value="' . (int) $link->id . '"'
                . (in_array((int) $link->id, array_map('intval', (array) $this->value), true) ? ' checked' : '')
                . '> ' . $label('UNLINK') . '</label></div><span role="status"></span></li>';
        }
        return $html . '</ul></div>';
    }
}
