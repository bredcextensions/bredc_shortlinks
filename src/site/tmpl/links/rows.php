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
        $active = $policy::available($item);
        $url = $this->shortUrl($item->alias);
        ?>
        <article class="bsl-grid" aria-label="<?= $e($item->alias) ?>">
            <div class="bsl-link">
                <?php if ($canEdit && ($admin || !$item->blocked)) : ?>
                    <input type="checkbox" class="form-check-input me-1" form="bsl-batch" name="selected[]" value="<?= $id ?>"
                        aria-label="<?= $t('BATCH_PICK') ?> <?= $e($item->alias) ?>">
                <?php endif ?>
                <strong><?= $e($item->title) ?></strong>
                <small><?= $t('F_'.strtoupper($item->link_state)) ?> · <?= $e(str_replace('T',' ',$policy::local($item->starts_at).' – '.$policy::local($item->ends_at))) ?></small>
                <input readonly class="bsl-url" <?= $active ? 'data-url' : '' ?>
                    aria-label="<?= $t('LINK') ?>" value="<?= $e($url) ?>">
                <small title="<?= $e($item->destination) ?>"><?= $e($item->destination) ?></small>
                <?php if ($admin) : ?>
                    <small class="bsl-meta">
                        <?= $t('OWNER') ?> <?= $e($item->owner_username ?? $t('UNKNOWN_USER')) ?> · <?= $e($item->created) ?> UTC
                    </small>
                <?php endif ?>
                <?php if ($active) : ?>
                    <button type="button" class="btn btn-sm btn-primary" aria-label="<?= $t('BUTTON') ?> · <?= $e($item->alias) ?>" data-copy
                        data-ok="<?= $t('COPIED') ?>" data-fail="<?= $t('COPY') ?>"><?= $t('BUTTON') ?></button>
                    <button type="button" hidden class="btn btn-sm btn-outline-secondary"
                        aria-label="<?= $t('QR') ?> · <?= $e($item->alias) ?>" data-qr aria-controls="bsl-qr-<?= $id ?>" aria-expanded="false"><?= $t('QR') ?></button>
                    <span role="status"></span>
                    <div hidden data-image id="bsl-qr-<?= $id ?>">
                        <label class="d-block"><?= $t('QR_SIZE') ?>
                            <select data-size class="form-select form-select-sm">
                            <?php foreach ([256,512,1024] as $px) : ?>
                                <option value="<?= $px ?>" <?= (int)$policy::option('qr_size',512)===$px ? 'selected' : '' ?>><?= $px ?></option>
                            <?php endforeach ?>
                            </select>
                        </label>
                        <a aria-label="<?= $t('SVG') ?> · <?= $e($item->alias) ?>" data-svg class="d-block" download="<?= $e($item->alias) ?>.svg"><?= $t('SVG') ?></a>
                        <a aria-label="<?= $t('DOWNLOAD') ?> · <?= $e($item->alias) ?>" download="<?= $e($item->alias) ?>.png"><?= $t('DOWNLOAD') ?></a>
                    </div>
                <?php else : ?>
                    <span class="bsl-status"><?= $t('F_'.strtoupper($item->link_state)) ?></span>
                <?php endif ?>
            </div>
            <div class="bsl-count">
                <span><?= $t('CLICKS') ?></span> <?= (int) $item->clicks ?>
                <?php $days=$item->days; ksort($days); $peak=max(1,max($days)); ?>
                <details><summary><?= $t('STATS') ?></summary>
                    <div class="bsl-stats">
                    <?= $t('PERIODS') ?><br>
                    <b><?= $days[0] ?> · <?= $days[1] ?> · <?= array_sum(array_slice($days,0,7)) ?> · <?= array_sum($days) ?></b>
                    <div class="d-flex align-items-end gap-1">
                    <?php foreach (array_reverse($days,true) as $age=>$hits) : ?>
                        <svg width="6" height="42" viewBox="0 0 6 42" role="img"><title><?= gmdate('Y-m-d',time()-86400*$age) ?> · <?= $hits ?></title>
                        <rect fill="currentColor" x="0" y="<?= 42-round(42*$hits/$peak) ?>" width="6" height="<?= round(42*$hits/$peak) ?>"/></svg>
                    <?php endforeach ?>
                    </div>
                    <?= $t('AVERAGE') ?> <?= round(array_sum($days)/30,2) ?><br>
                    <?= $t('LAST') ?> <?= $e(str_replace('T',' ',$policy::local($item->last_click))) ?: '—' ?>
                    <?php if ($item->months) : ?>
                        <div><?= $t('MONTHLY') ?> <?= round(array_sum($item->months)/count($item->months),2) ?></div>
                        <?php foreach ($item->months as $month=>$hits) : ?><small><?= $e($month) ?> · <?= $hits ?></small><br><?php endforeach ?>
                    <?php endif ?>
                    <p><?= $t('WHOLE') ?></p>
                    </div>
                </details>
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
                        aria-label="<?= $t('EDIT_BTN') ?> · <?= $e($item->alias) ?>" popovertarget="bsl-edit-<?= $id ?>"><?= $t('EDIT_BTN') ?></button>
                    <form method="post" action="<?= $e($action) ?>">
                        <?php $fields($item); ?>
                        <button class="btn btn-sm btn-outline-secondary" name="operation" aria-label="<?= $t($item->published ? 'DISABLE' : 'ENABLE') ?> · <?= $e($item->alias) ?>" value="<?= $item->published ? 'disable' : 'enable' ?>">
                            <?= $t($item->published ? 'DISABLE' : 'ENABLE') ?>
                        </button>
                        <?php if ($admin) : ?>
                            <button class="btn btn-sm btn-outline-warning" name="operation" aria-label="<?= $t($item->blocked ? 'UNBLOCK' : 'BLOCK') ?> · <?= $e($item->alias) ?>" value="<?= $item->blocked ? 'unblock' : 'block' ?>">
                                <?= $t($item->blocked ? 'UNBLOCK' : 'BLOCK') ?>
                            </button>
                        <?php endif ?>
                    </form>
                    <div popover role="dialog" aria-labelledby="bsl-edit-heading-<?= $id ?>" id="bsl-edit-<?= $id ?>" class="bsl-panel">
                        <h3 id="bsl-edit-heading-<?= $id ?>"><?= $t('EDIT') ?> · <?= $e($item->alias) ?></h3>
                        <form method="post" action="<?= $e($action) ?>">
                            <?php $fields($item); ?>
                            <input class="form-control mb-3" autofocus type="url" name="destination" maxlength="2048"
                                required aria-label="<?= $t('URL') ?>" value="<?= $e($item->destination) ?>">
                            <?php $metadata($item); ?>
                            <button class="btn btn-primary" name="operation" value="edit"><?= \Joomla\CMS\Language\Text::_('JSAVE') ?></button>
                            <button type="button" class="btn btn-secondary" popovertarget="bsl-edit-<?= $id ?>"
                                popovertargetaction="hide"><?= $t('CLOSE') ?></button>
                        </form>
                    </div>
                <?php endif ?>
                <?php if ($canDelete && ($admin || !$item->blocked)) : ?>
                    <?php if ($hasUsage && $review !== $id) : ?>
                        <a class="btn btn-sm btn-outline-danger" aria-label="<?= $t('DELETE_BTN') ?> · <?= $e($item->alias) ?>" href="<?= $e($link($page) . '&bsl_review=' . $id) ?>"><?= $t('DELETE_BTN') ?></a>
                    <?php else : ?>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                        popovertarget="bsl-delete-<?= $id ?>"><?= $t('DELETE_BTN') ?></button>
                    <div popover role="dialog" aria-labelledby="bsl-delete-heading-<?= $id ?>" <?= $hasUsage ? 'data-bsl-review' : '' ?> id="bsl-delete-<?= $id ?>" class="bsl-panel">
                        <h3 id="bsl-delete-heading-<?= $id ?>"><?= $t('DELETE') ?> · <?= $e($item->alias) ?></h3>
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
                            <label class="d-block mb-3"><input autofocus type="checkbox" name="confirm" value="1" required> <?= $t('CONFIRM') ?></label>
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
