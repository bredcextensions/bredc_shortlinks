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
            $links = (new ArticleLinks($db))->linked($id, true);
        }
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'plg_content_bredcshortlinks.editor', 'plg_content_bredcshortlinks/editor.js',
            ['version' => '0.3.0-RC10.1'], ['type' => 'module'], ['editors']
        );
        $label = static fn(string $key) => htmlspecialchars(Text::_('PLG_CONTENT_BREDCSHORTLINKS_' . $key), ENT_QUOTES);
        $language = (string) $this->form->getValue('language');
        $samples = ArticleLinks::routes(Factory::getApplication(), 'bredc-route-sample', $language);
        $html = '<div data-bredc-editor data-samples="' . htmlspecialchars(json_encode($samples, JSON_THROW_ON_ERROR), ENT_QUOTES) . '" data-root="' . htmlspecialchars(\Joomla\CMS\Uri\Uri::root(), ENT_QUOTES)
            . '" data-all="' . $label('ALL') . '" data-none="' . $label('CLEAR') . '" data-limit="' . $label('LIMIT')
            . '" data-unlinked="' . $label('UNLINKED') . '" data-repair="' . $label('REPAIR') . '" data-missing="' . $label('MISSING') . '" data-no-match="' . $label('NO_MATCH') . '">'
            . '<div class="alert alert-warning text-break" role="alert" hidden data-broken></div><button type="button" class="btn btn-sm btn-secondary" data-scan>'
            . $label('SCAN') . '</button><div class="my-2 text-break" data-found data-empty="' . $label('NONE')
            . '" data-help="' . $label('SELECT') . '" data-error="' . $label('SCAN_ERROR') . '"></div>';
        if (!$links) {
            return $html . $label('EMPTY') . '</div>';
        }
        $html .= '<div data-plan data-stale="' . $label('STALE') . '" data-error="' . $label('SCAN_ERROR')
            . '" data-empty="' . $label('NO_MATCH') . '" data-restored="' . $label('RESTORED') . '">'
            . '<div class="d-flex flex-wrap gap-2 mb-2">'
            . '<button type="button" class="btn btn-sm btn-secondary" data-preview>' . $label('BULK') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-undo hidden>' . $label('UNDO') . '</button></div>'
            . '<section class="border rounded p-2 mb-3 text-break" hidden data-review>'
            . '<strong>' . $label('REVIEW') . '</strong><ul data-changes></ul>'
            . '<button type="button" class="btn btn-sm btn-primary me-2" data-apply>' . $label('APPLY') . '</button>'
            . '<button type="button" class="btn btn-sm btn-secondary" data-cancel>' . $label('CANCEL') . '</button></section>'
            . '<div role="status" data-feedback></div></div><ul class="list-unstyled">';
        foreach ($links as $link) {
            $short = ArticleLinks::shortUrl(Factory::getApplication(), $link->alias, $language);
            $active = empty($link->deleted) && $link->published && !$link->blocked;
            $html .= '<li data-id="' . (int) $link->id . '" data-state="' . ($active ? 'active' : (!empty($link->deleted) ? 'deleted' : 'disabled'))
                . '" data-blocked="' . (int) $link->blocked . '" data-route="' . htmlspecialchars($short, ENT_QUOTES) . '" class="mb-2 text-break" data-linked-url="' . htmlspecialchars($link->destination, ENT_QUOTES) . '"><strong>' . htmlspecialchars($link->alias, ENT_QUOTES)
                . '</strong> &rarr; ' . htmlspecialchars($link->destination, ENT_QUOTES);
            $html .= '<div class="small fw-bold">' . $label('CLICKS') . ' · ' . (int) $link->clicks . '</div>';
            if ($active) {
                $html .= '<label class="d-block">' . $label('ANCHOR')
                    . '<input class="form-control form-control-sm" data-anchor maxlength="120"></label>';
                $html .= '<label class="d-block">' . Text::_('PLG_CONTENT_BREDCSHORTLINKS_TAG')
                    . '<input class="form-control form-control-sm" readonly data-link-id="' . (int) $link->id
                    . '" data-short-url="' . htmlspecialchars($short, ENT_QUOTES) . '" value="{bredcshortlinks id '
                    . (int) $link->id . '}"></label>';
            } else {
                $html .= '<span class="badge bg-danger">' . $label(!empty($link->deleted) ? 'DELETED' : 'INACTIVE') . '</span>';
            }
            $html .= '<div class="d-flex flex-wrap align-items-center gap-2 mt-1">';
            if ($active) {
                $html .= '<label><input type="checkbox" data-choose> ' . $label('CHOOSE') . '</label>';
                foreach (['COPY', 'INSERT', 'INSERT_URL', 'REPLACE'] as $action) {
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
