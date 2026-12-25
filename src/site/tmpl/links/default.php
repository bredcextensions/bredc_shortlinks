<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */
 defined("_JEXEC") or die; ?>
<form action="<?= $e($action) ?>" method="post" class="bsl-card bsl-create">
    <label for="bredc-url"><?= $t('URL') ?></label>
    <input id="bredc-url" class="form-control mb-2" type="url" name="destination" maxlength="2048" required placeholder="https://example.org/">
    <label for="bredc-alias"><?= $t('ALIAS') ?></label>
    <input id="bredc-alias" class="form-control" name="alias" maxlength="48" pattern="[a-z0-9][a-z0-9\-]{2,47}" aria-describedby="bredc-help">
    <small id="bredc-help"><?= $t('HELP') ?></small>
    <?php $metadata(); ?>
    <button class="btn btn-primary d-block mt-2" name="task" value="display.save"><?= $t('CREATE') ?></button>
    <?= \Joomla\CMS\HTML\HTMLHelper::_('form.token') ?>
</form>
