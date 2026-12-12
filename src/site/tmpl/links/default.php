<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$escape = static fn ($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$t = static fn ($key) => Text::_('COM_BREDCSHORTLINKS_' . $key);
?>
<h1><?= $t('TITLE') ?></h1>
<form action="<?= $escape($action) ?>" method="post" class="mb-4">
    <label for="bredc-url"><?= $t('URL') ?></label>
    <input id="bredc-url" class="form-control mb-2" type="url" name="destination" maxlength="2048" required placeholder="https://example.org/">
    <label for="bredc-alias"><?= $t('ALIAS') ?></label>
    <input id="bredc-alias" class="form-control" name="alias" maxlength="48" pattern="[a-z0-9][a-z0-9\-]{2,47}" aria-describedby="bredc-help">
    <small id="bredc-help"><?= $t('HELP') ?></small>
    <button class="btn btn-primary d-block mt-2" name="task" value="display.save"><?= $t('CREATE') ?></button>
    <?= HTMLHelper::_('form.token') ?>
</form>
<?php foreach ($items as $item) : ?>
<article class="border-top py-3">
    <h2 class="h5"><?= $escape($item->alias) ?></h2>
    <p class="text-break"><?= $escape($item->destination) ?></p>
    <?php if ($item->published) : ?>
        <label class="w-100"><?= $t('COPY') ?>
            <input class="form-control" readonly value="<?= $escape($this->shortUrl($item->alias)) ?>">
        </label>
        <?php if ($canDisable) : ?>
            <form action="<?= $escape($action) ?>" method="post">
                <input type="hidden" name="operation" value="disable">
                <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                <button class="btn btn-outline-danger mt-2" name="task" value="display.save"><?= $t('DISABLE') ?></button>
                <?= HTMLHelper::_('form.token') ?>
            </form>
        <?php endif ?>
    <?php else : ?>
        <strong><?= $t('DISABLED') ?></strong>
    <?php endif ?>
</article>
<?php endforeach ?>
