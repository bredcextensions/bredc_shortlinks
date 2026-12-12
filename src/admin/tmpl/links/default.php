<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$e = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn ($key) => Text::_('COM_BREDCSHORTLINKS_' . $key);
$link = static fn ($n) => Route::_($base . '&q=' . rawurlencode($search) . '&p=' . $n, false);
$fields = static function ($item) use ($page, $e, $search) {
    echo '<input type="hidden" name="task" value="display.save">'
        . '<input type="hidden" name="id" value="' . (int) $item->id . '">'
        . '<input type="hidden" name="p" value="' . $page . '">'
        . '<input type="hidden" name="q" value="' . $e($search) . '">'
        . HTMLHelper::_('form.token');
};
?>
<section class="bsl">
    <header class="bsl-row">
        <h1><?= $t($admin ? 'ALL' : 'TITLE') ?></h1>
        <span><?= $t('RESULTS') ?> · <?= $total ?></span>
    </header>
    <?php if (!$admin) : ?>
        <?php require JPATH_SITE . '/components/com_bredcshortlinks/tmpl/links/default.php'; ?>
    <?php endif ?>
    <form class="bsl-row" method="get" action="<?= $e(\Joomla\CMS\Uri\Uri::base()) ?>index.php" role="search">
        <?php parse_str(parse_url($base, PHP_URL_QUERY), $params); foreach ($params as $name => $value) : ?>
            <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($value) ?>">
        <?php endforeach ?>
        <input type="search" class="form-control" name="q" value="<?= $e($search) ?>"
            aria-label="<?= $t('SEARCH') ?>" placeholder="<?= $t('SEARCH') ?>">
        <button class="btn btn-secondary"><?= Text::_('JSEARCH_FILTER_SUBMIT') ?></button>
        <?php if ($search !== '') : ?>
            <a href="<?= $e(Route::_($base, false)) ?>"><?= Text::_('JSEARCH_FILTER_CLEAR') ?></a>
        <?php endif ?>
    </form>
    <?php if (!$items) : ?><p><?= $t('EMPTY') ?></p><?php endif ?>
    <?php foreach ($items as $item) :
        $active = $item->published && !$item->blocked;
        $state = $item->blocked ? 'BLOCKED' : ($active ? 'ACTIVE' : 'INACTIVE');
        ?>
        <article class="bsl-card">
            <div class="bsl-row">
                <h2><?= $e($item->alias) ?></h2>
                <span class="bsl-status <?= $active ? 'bsl-on' : '' ?>"><?= $t($state) ?></span>
                <span><?= $t('CLICKS') ?> · <?= (int) $item->clicks ?></span>
                <?php if ($admin) : ?><span><?= $t('OWNER') ?> #<?= (int) $item->owner_id ?></span><?php endif ?>
                <small><?= $e($item->created) ?> UTC</small>
            </div>
            <p dir="auto"><?= $e($item->destination) ?></p>
            <?php if ($active && !$admin) : ?>
                <div class="bsl-row">
                    <input class="form-control" data-url readonly aria-label="<?= $t('COPY') ?>"
                        value="<?= $e($this->shortUrl($item->alias)) ?>">
                    <button type="button" hidden class="btn btn-primary" data-copy
                        data-ok="<?= $t('COPIED') ?>" data-fail="<?= $t('COPY') ?>"><?= $t('BUTTON') ?></button>
                    <button type="button" hidden class="btn btn-outline-secondary" data-qr
                        aria-expanded="false"><?= $t('QR') ?></button>
                </div>
                <span role="status"></span>
                <div hidden data-image>
                    <a download="<?= $e($item->alias) ?>.png"><?= $t('DOWNLOAD') ?></a>
                </div>
            <?php endif ?>
            <div class="bsl-row">
                <?php if ($canEdit && ($admin || !$item->blocked)) : ?>
                    <form method="post" action="<?= $e($action) ?>">
                        <?php $fields($item); ?>
                        <button class="btn btn-outline-secondary" name="operation" value="<?= $item->published ? 'disable' : 'enable' ?>">
                            <?= $t($item->published ? 'DISABLE' : 'ENABLE') ?>
                        </button>
                        <?php if ($admin) : ?>
                            <button class="btn btn-outline-danger" name="operation" value="<?= $item->blocked ? 'unblock' : 'block' ?>">
                                <?= $t($item->blocked ? 'UNBLOCK' : 'BLOCK') ?>
                            </button>
                        <?php endif ?>
                    </form>
                <?php endif ?>
            </div>
            <?php if ($canEdit && ($admin || !$item->blocked)) : ?>
                <details>
                    <summary><?= $t('EDIT') ?></summary>
                    <form class="bsl-row" action="<?= $e($action) ?>" method="post">
                        <?php $fields($item); ?>
                        <input class="form-control" type="url" name="destination" maxlength="2048" required
                            aria-label="<?= $t('URL') ?>" value="<?= $e($item->destination) ?>">
                        <button class="btn btn-primary" name="operation" value="edit"><?= Text::_('JSAVE') ?></button>
                    </form>
                </details>
            <?php endif ?>
            <?php if ($canDelete && ($admin || !$item->blocked)) : ?>
                <details>
                    <summary><?= $t('DELETE') ?></summary>
                    <form class="bsl-row" method="post" action="<?= $e($action) ?>">
                        <?php $fields($item); ?>
                        <label><input type="checkbox" name="confirm" value="1" required> <?= $t('CONFIRM') ?></label>
                        <button class="btn btn-danger" name="operation" value="delete"><?= $t('DELETE') ?></button>
                    </form>
                </details>
            <?php endif ?>
        </article>
    <?php endforeach ?>
    <?php if ($pages > 1) : ?>
        <nav class="bsl-row">
            <?php if ($page > 1) : ?><a href="<?= $e($link($page - 1)) ?>"><?= $t('PREV') ?></a><?php endif ?>
            <span><?= $page ?> / <?= $pages ?></span>
            <?php if ($page < $pages) : ?><a href="<?= $e($link($page + 1)) ?>"><?= $t('NEXT') ?></a><?php endif ?>
        </nav>
    <?php endif ?>
</section>
