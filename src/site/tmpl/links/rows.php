<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */
 defined('_JEXEC') or die; ?>
<div class="bsl-list">
    <div class="bsl-grid bsl-head" aria-hidden="true">
        <span><?= $t('LINK') ?></span>
        <span><?= $t('CLICKS') ?></span>
        <?php if ($hasUsage) : ?><span><?= $t('USAGE') ?></span><?php endif ?>
        <span><?= $t('ACTIONS') ?></span>
    </div>
    <?php foreach ($items as $item) :
        $id = (int) $item->id;
        $active = $item->published && !$item->blocked;
        $url = $this->shortUrl($item->alias);
        ?>
        <article class="bsl-grid" aria-label="<?= $e($item->alias) ?>">
            <div class="bsl-link">
                <input readonly class="bsl-url" <?= $active ? 'data-url' : '' ?>
                    aria-label="<?= $t('LINK') ?>" value="<?= $e($url) ?>">
                <small title="<?= $e($item->destination) ?>"><?= $e($item->destination) ?></small>
                <?php if ($admin) : ?>
                    <small class="bsl-meta">
                        <?= $t('OWNER') ?> <?= $e($item->owner_username ?? $t('UNKNOWN_USER')) ?> · <?= $e($item->created) ?> UTC
                    </small>
                <?php endif ?>
                <?php if ($active) : ?>
                    <button type="button" class="btn btn-sm btn-primary" data-copy
                        data-ok="<?= $t('COPIED') ?>" data-fail="<?= $t('COPY') ?>"><?= $t('BUTTON') ?></button>
                    <button type="button" hidden class="btn btn-sm btn-outline-secondary"
                        data-qr aria-expanded="false"><?= $t('QR') ?></button>
                    <span role="status"></span>
                    <div hidden data-image>
                        <a download="<?= $e($item->alias) ?>.png"><?= $t('DOWNLOAD') ?></a>
                    </div>
                <?php else : ?>
                    <span class="bsl-status"><?= $t($item->blocked ? 'BLOCKED' : 'INACTIVE') ?></span>
                <?php endif ?>
            </div>
            <div class="bsl-count">
                <span><?= $t('CLICKS') ?></span> <?= (int) $item->clicks ?>
            </div>
            <?php if ($hasUsage) : ?>
                <div class="bsl-usage text-break">
                    <?php if (!empty($usage[$id])) : ?>
                        <details>
                            <summary><?= $t('ARTICLES') ?> (<?= $usageCounts[$id] ?>)</summary>
                            <ul class="mb-1">
                                <?php foreach ($usage[$id] as $article) : ?>
                                    <li><a href="index.php?option=com_content&amp;task=article.edit&amp;id=<?= (int) $article->id ?>"><?= $e($article->title) ?></a></li>
                                <?php endforeach ?>
                            </ul>
                        </details>
                    <?php else : ?>
                        <?= $t('ARTICLES') ?> (<?= (int) ($usageCounts[$id] ?? 0) ?>)
                    <?php endif ?>
                </div>
            <?php endif ?>
            <div class="bsl-actions">
                <?php if ($canEdit && ($admin || !$item->blocked)) : ?>
                    <button type="button" class="btn btn-sm btn-outline-primary"
                        popovertarget="bsl-edit-<?= $id ?>"><?= $t('EDIT_BTN') ?></button>
                    <form method="post" action="<?= $e($action) ?>">
                        <?php $fields($item); ?>
                        <button class="btn btn-sm btn-outline-secondary" name="operation" value="<?= $item->published ? 'disable' : 'enable' ?>">
                            <?= $t($item->published ? 'DISABLE' : 'ENABLE') ?>
                        </button>
                        <?php if ($admin) : ?>
                            <button class="btn btn-sm btn-outline-warning" name="operation" value="<?= $item->blocked ? 'unblock' : 'block' ?>">
                                <?= $t($item->blocked ? 'UNBLOCK' : 'BLOCK') ?>
                            </button>
                        <?php endif ?>
                    </form>
                    <div popover id="bsl-edit-<?= $id ?>" class="bsl-panel">
                        <h3><?= $t('EDIT') ?> · <?= $e($item->alias) ?></h3>
                        <form method="post" action="<?= $e($action) ?>">
                            <?php $fields($item); ?>
                            <input class="form-control mb-3" autofocus type="url" name="destination" maxlength="2048"
                                required aria-label="<?= $t('URL') ?>" value="<?= $e($item->destination) ?>">
                            <button class="btn btn-primary" name="operation" value="edit"><?= \Joomla\CMS\Language\Text::_('JSAVE') ?></button>
                            <button type="button" class="btn btn-secondary" popovertarget="bsl-edit-<?= $id ?>"
                                popovertargetaction="hide"><?= $t('CLOSE') ?></button>
                        </form>
                    </div>
                <?php endif ?>
                <?php if ($canDelete && ($admin || !$item->blocked)) : ?>
                    <?php if ($hasUsage && $review !== $id) : ?>
                        <a class="btn btn-sm btn-outline-danger" href="<?= $e($link($page) . '&bsl_review=' . $id) ?>"><?= $t('DELETE_BTN') ?></a>
                    <?php else : ?>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                        popovertarget="bsl-delete-<?= $id ?>"><?= $t('DELETE_BTN') ?></button>
                    <div popover <?= $hasUsage ? 'data-bsl-review' : '' ?> id="bsl-delete-<?= $id ?>" class="bsl-panel">
                        <h3><?= $t('DELETE') ?> · <?= $e($item->alias) ?></h3>
                        <?php if (!empty($pasted[$id])) : ?>
                            <div class="alert alert-warning" role="alert"><?= $t('PASTED') ?> (<?= (int) $pasted[$id] ?>)</div>
                        <?php endif ?>
                        <?php if (!empty($usageCounts[$id])) : ?>
                            <div class="alert alert-warning" role="alert">
                                <?= $t('IN_USE') ?> <?= $t('ARTICLES') ?> (<?= $usageCounts[$id] ?>)
                                <ul class="mb-0">
                                    <?php foreach ($usage[$id] ?? [] as $article) : ?>
                                        <li><?= $e($article->title) ?></li>
                                    <?php endforeach ?>
                                </ul>
                            </div>
                        <?php endif ?>
                        <form method="post" action="<?= $e($action) ?>">
                            <?php $fields($item); ?>
                            <label class="d-block mb-3"><input type="checkbox" name="confirm" value="1" required> <?= $t('CONFIRM') ?></label>
                            <button class="btn btn-danger" name="operation" value="delete"><?= $t('DELETE') ?></button>
                            <button type="button" class="btn btn-secondary" popovertarget="bsl-delete-<?= $id ?>"
                                popovertargetaction="hide"><?= $t('CLOSE') ?></button>
                        </form>
                    </div>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
</div>
