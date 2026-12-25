<?php
// SPDX-License-Identifier: GPL-2.0-or-later
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn ($k) => Text::_('COM_BREDCSHORTLINKS_' . $k);
$others = array_diff_key($preview['sites'], $preview['ours']);
?>
<section class="card p-3">
    <div><a href="<?= $e(Route::_('index.php?option=com_bredcshortlinks',false)) ?>"><?= $t('BACK_LINKS') ?></a></div>
    <h2 class="mt-3"><?= $t('SITE_PREVIEW') ?></h2>
    <p><?= $t('SITE_READ') ?></p>
    <div class="table-responsive">
        <table class="table table-striped">
            <caption class="caption-top"><?= $t('SITE_ROWS') ?> (<?= count($preview['ours']) ?>)</caption>
            <thead><tr><?php foreach (['ID','SITE_HOST','SITE_STATE','SITE_OWNERS','SITE_PLAN'] as $key) : ?>
                <th scope="col"><?= $key === 'ID' ? 'ID' : $t($key) ?></th>
            <?php endforeach ?></tr></thead>
            <tbody>
            <?php foreach ($preview['ours'] as $id=>$site) : ?>
                <tr><th scope="row"><?= (int) $id ?></th>
                <td class="text-break"><?= $e($site['host']) ?><br><?= $t($site['standard'] ? 'SITE_STANDARD' : 'SITE_CUSTOM') ?></td>
                <td><?= Text::_($site['enabled'] ? 'JENABLED' : 'JDISABLED') ?></td>
                <td class="text-break"><?= $e(implode(', ', $site['owners'])) ?></td>
                <td><?= $t(!$preview['ready'] ? 'SITE_REVIEW' : (count($site['owners'])>1 ? 'SITE_SHARED' : ($site['enabled'] ? 'SITE_KEEP' : 'SITE_OFF'))) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <details class="mb-3"><summary><?= $t('SITE_OTHERS') ?> (<?= count($others) ?>)</summary>
        <ul><?php foreach ($others as $id=>$site) : ?>
            <li class="text-break">#<?= (int) $id ?> · <?= $e(implode(', ', $site['owners'])) ?> · <?= Text::_($site['enabled'] ? 'JENABLED' : 'JDISABLED') ?></li>
        <?php endforeach ?></ul>
    </details>
    <div class="alert alert-warning"><?= $t('SITE_SCOPE') ?></div>
    <?php if (!$preview['ready']) : ?>
        <p role="alert"><?= $t('SITE_REVIEW') ?></p>
    <?php else : ?>
        <form method="post" action="<?= $e(Route::_('index.php?option=com_bredcshortlinks',false)) ?>">
            <input type="hidden" name="task" value="display.recover">
            <input type="hidden" name="review" value="<?= $e($review) ?>">
            <?= HTMLHelper::_('form.token') ?>
            <div class="form-check mb-3">
                <input class="form-check-input" id="bsl-confirm" type="checkbox" name="confirmed" value="1" required>
                <label class="form-check-label" for="bsl-confirm"><?= $t('SITE_CONFIRM') ?></label>
            </div>
            <button type="submit" class="btn btn-danger"><?= $t('SITE_RUN') ?></button>
        </form>
    <?php endif ?>
</section>
