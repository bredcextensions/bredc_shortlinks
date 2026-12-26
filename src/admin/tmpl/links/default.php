<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$e = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn ($key) => Text::_('COM_BREDCSHORTLINKS_' . $key);
$policy = \Bredc\Component\Bredcshortlinks\Administrator\Policy::class;
$metadata = static function ($row=null) use ($policy,$e,$t) { ?>
    <label class="d-block"><?= $t('LINK_TITLE') ?><input class="form-control" name="bsl_title" maxlength="160" value="<?= $e($row->title ?? '') ?>"></label>
    <label class="d-block"><?= $t('NOTE') ?><textarea class="form-control" name="bsl_note" maxlength="1000"><?= $e($row->description ?? '') ?></textarea></label>
    <div class="d-flex flex-wrap gap-2 mb-2">
    <?php foreach (['starts_at','ends_at'] as $key) : ?>
        <label><?= $t(strtoupper($key)) ?> (<?= $e($policy::zone()->getName()) ?>)
        <input class="form-control" type="datetime-local" step="1" name="<?= $key ?>" value="<?= $e($policy::local($row->$key ?? null)) ?>"></label>
    <?php endforeach ?>
    </div>
<?php };
$link = static fn ($n) => Route::_($base . $extra . '&q=' . rawurlencode($search) . '&bsl_usage=' . $filter . '&p=' . $n, false);
$fields = static function ($item) use ($page, $e, $search, $filter) {
    echo '<input type="hidden" name="task" value="display.save">'
        . '<input type="hidden" name="id" value="' . (int) $item->id . '">'
        . '<input type="hidden" name="p" value="' . $page . '">'
        . '<input type="hidden" name="q" value="' . $e($search) . '">'
        . '<input type="hidden" name="bsl_usage" value="' . $e($filter) . '">'
        . '<input type="hidden" name="revision" value="' . (int) ($item->edit_revision ?? -1) . '">'
        . HTMLHelper::_('form.token');
};
?>
<section class="bsl<?= $admin ? ' bsl-admin' : '' ?>">
    <header class="bsl-row">
        <h1><?= $t($admin ? 'ALL' : 'TITLE') ?></h1>
        <span><?= $t('RESULTS') ?> · <?= $total ?></span>
        <?php if ($admin && \Bredc\Component\Bredcshortlinks\Administrator\UpdateSiteRebuild::allowed()) : ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= $e(Route::_('index.php?option=com_bredcshortlinks&task=display.updates', false)) ?>"><?= $t('SITES') ?></a>
        <?php endif ?>
    </header>
    <?php if ($expiring) : ?>
        <details class="alert alert-warning">
            <summary><?= $t('NOTICE') ?> (<?= count($expiring)>10 ? '10+' : count($expiring) ?>)</summary>
            <ul class="mb-0">
                <?php foreach (array_slice($expiring,0,10) as $notice) : ?>
                    <li><?= $e($notice->alias) ?> · <?= $e($notice->ends_at) ?> UTC</li>
                <?php endforeach ?>
            </ul>
        </details>
    <?php endif ?>
    <?php if (!$admin) : ?>
        <?php require JPATH_SITE . '/components/com_bredcshortlinks/tmpl/links/default.php'; ?>
    <?php endif ?>
    <form class="bsl-row" method="get" action="<?= $e(\Joomla\CMS\Uri\Uri::base()) ?>index.php" role="search">
        <?php parse_str(parse_url($base, PHP_URL_QUERY), $params); foreach ($params as $name => $value) : ?>
            <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($value) ?>">
        <?php endforeach ?>
        <input type="search" class="form-control" name="q" value="<?= $e($search) ?>"
            aria-label="<?= $t('SEARCH') ?>" placeholder="<?= $t('SEARCH') ?>">
        <?php if ($hasUsage) : ?>
            <select class="form-select w-auto" name="bsl_usage" aria-label="<?= $t('USAGE') ?>">
                <?php foreach (['' => 'ANY', 'used' => 'USED', 'unused' => 'UNUSED'] as $value => $key) : ?>
                    <option value="<?= $value ?>" <?= $filter === $value ? 'selected' : '' ?>><?= $t($key) ?></option>
                <?php endforeach ?>
            </select>
        <?php endif ?>
        <?php foreach (['status'=>['','scheduled','active','expiring','expired','disabled','blocked'],
            'sort'=>['','created','title','alias','clicks','expiry']] as $key=>$values) : ?>
            <select class="form-select w-auto" name="bsl_<?= $key ?>" aria-label="<?= $t('F_'.strtoupper($key)) ?>">
            <?php foreach ($values as $value) : ?>
                <option value="<?= $value ?>" <?= $filters[$key]===$value?'selected':'' ?>><?= $t('F_'.strtoupper($value ?: $key)) ?></option>
            <?php endforeach ?>
            </select>
        <?php endforeach ?>
        <?php foreach (['domain'=>'text','date'=>'date','owner'=>'number','zero'=>'checkbox'] as $key=>$type) :
            if ($key==='owner' && !$admin) continue; ?>
            <label><?= $t('F_'.strtoupper($key)) ?>
            <input class="<?= $key==='zero'?'form-check-input':'form-control' ?>" type="<?= $type ?>" name="bsl_<?= $key ?>"
                value="<?= $key==='zero'?'1':$e($filters[$key]) ?>" <?= $key==='zero' && $filters[$key]?'checked':'' ?>></label>
        <?php endforeach ?>
        <button class="btn btn-secondary"><?= Text::_('JSEARCH_FILTER_SUBMIT') ?></button>
        <?php if ($extra || $search !== '' || $filter !== '') : ?>
            <a href="<?= $e(Route::_($base, false)) ?>"><?= Text::_('JSEARCH_FILTER_CLEAR') ?></a>
        <?php endif ?>
    </form>
    <?php if ($results) : ?>
        <section class="alert alert-info" role="status">
            <strong><?= $t('BATCH_RESULTS') ?> · <?= $t(strtoupper($lastAction)) ?></strong>
            <ul class="mb-0">
                <?php foreach ($results as $resultId=>$result) : ?>
                    <li>#<?= (int)$resultId ?> — <?= $t('BATCH_'.$result) ?></li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endif ?>
    <form class="bsl-row" method="post" id="bsl-batch" action="<?= $e($action) ?>">
        <input type="hidden" name="task" value="display.batch">
        <input type="hidden" name="pageKey" value="<?= $e($pageKey) ?>">
        <?= HTMLHelper::_('form.token') ?>
        <button class="btn btn-sm btn-outline-primary" name="intent" value="export"><?= $t('BATCH_EXPORT') ?> (<?= (int)$total ?>)</button>
        <?php if ($canEdit && $items) : ?>
            <label><input type="checkbox" data-bsl-all> <?= $t('BATCH_PAGE') ?></label>
            <span data-bsl-count aria-live="polite">0 / <?= count($items) ?></span>
            <select class="form-select form-select-sm w-auto" name="bulkAction" aria-label="<?= $t('BATCH_ACTION') ?>">
                <option value=""><?= $t('BATCH_ACTION') ?></option>
                <?php foreach ($admin ? ['enable','disable','block','unblock'] : ['enable','disable'] as $op) : ?>
                    <option value="<?= $op ?>"><?= $t(strtoupper($op)) ?></option>
                <?php endforeach ?>
            </select>
            <button class="btn btn-sm btn-primary" name="intent" value="apply"><?= $t('BATCH_APPLY') ?></button>
        <?php endif ?>
        <?php if ($canEdit && $undo) : ?>
            <input type="hidden" name="undoKey" value="<?= $e($undo['key']) ?>">
            <button class="btn btn-sm btn-outline-secondary" name="intent" value="undo"><?= $t('BATCH_UNDO') ?> (<?= count($undo['versions']) ?>) · <?= $t(strtoupper($undo['operation'])) ?></button>
            <small><?= $t('BATCH_WINDOW') ?></small>
        <?php endif ?>
    </form>
    <?php if (!$items) : ?><p><?= $t('EMPTY') ?></p><?php endif ?>
    <?php if ($items) : ?>
        <?php require JPATH_SITE . '/components/com_bredcshortlinks/tmpl/links/rows.php'; ?>
    <?php endif ?>
    <?php if ($pages > 1) : ?>
        <nav class="bsl-row">
            <?php if ($page > 1) : ?><a href="<?= $e($link($page - 1)) ?>"><?= $t('PREV') ?></a><?php endif ?>
            <span><?= $page ?> / <?= $pages ?></span>
            <?php if ($page < $pages) : ?><a href="<?= $e($link($page + 1)) ?>"><?= $t('NEXT') ?></a><?php endif ?>
        </nav>
    <?php endif ?>
    <?php if ($canDelete && ($trash || $before)) : ?>
        <details id="bsl-trash" <?= $before ? 'open' : '' ?>>
            <summary><?= $t('TRASH') ?></summary>
            <p><?= $t('CONFIRM') ?></p>
            <?php foreach (array_slice($trash,0,20) as $record) : ?>
                <form class="bsl-row" method="post" action="<?= $e($action) ?>">
                    <?php $fields($record) ?>
                    <strong><?= $e($record->alias) ?></strong>
                    <button class="btn btn-sm btn-outline-primary" aria-label="<?= $t('RESTORE') ?> · <?= $e($record->alias) ?>" name="operation" value="restore"><?= $t('RESTORE') ?></button>
                </form>
            <?php endforeach ?>
            <?php if ($before) : ?><a href="<?= $e($link($page)) ?>"><?= $t('TRASH') ?></a><?php endif ?>
            <?php if (count($trash)>20) : ?><a href="<?= $e($link($page).'&trash_before='.(int)$trash[19]->id) ?>#bsl-trash"><?= $t('NEXT') ?></a><?php endif ?>
        </details>
    <?php endif ?>
    <footer class="bsl-credit">&copy; <?= gmdate('Y') ?> <a href="https://bredc.com">BREDC</a></footer>
</section>
