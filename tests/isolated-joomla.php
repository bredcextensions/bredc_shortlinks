<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// CLI only, from a disposable Joomla root created by shortlinks-beta6.yml.
use Joomla\CMS\Factory;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Language;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;

if (PHP_SAPI !== 'cli' || !getenv('RUNNER_TEMP') || getcwd() !== getenv('RUNNER_TEMP') . '/site') exit(1);
define('_JEXEC', 1);
define('JPATH_BASE', getcwd());
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
$container = Factory::getContainer();
foreach (['session','session.web',Joomla\Session\SessionInterface::class,
    Joomla\Session\Session::class,Joomla\CMS\Session\Session::class] as $alias) {
    $container->alias($alias, 'session.web.site');
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$app = Factory::$application = $container->get(SiteApplication::class);
$app->createExtensionNamespaceMap();
$db = $container->get(DatabaseInterface::class);
if ($db->getPrefix() !== 'qa_') throw new RuntimeException('Wrong test database');
$plugin = $app->bootPlugin('bredcshortlinks', 'content');
if ($argv[1] === 'write') {
    $service = new ArticleLinks($db);
    $service->save(9001, (int) $argv[2], ['https://example.org/shared' => '']);
    echo "Saved shared URL\n";
    exit;
}
foreach ([901 => true, 902 => false] as $id => $allowed) {
    $user = $container->get(UserFactoryInterface::class)->loadUserById($id);
    $app->loadIdentity($user);
    $form = new Form('com_content.article');
    $form->load('<form><fieldset name="base"/></form>');
    $plugin->prepareForm(new PrepareFormEvent('onContentPrepareForm', ['subject'=>$form,'data'=>[]]));
    if (isset($form->getFieldsets()['bredcshortlinks']) !== $allowed
        || $user->authorise('core.delete', 'com_bredcshortlinks')) {
        throw new RuntimeException("Unexpected permissions $id");
    }
    echo "PASS Joomla form access $id\n";
}
foreach (['nb-NO'=>'Finn nettadresser i artikkelen','en-GB'=>'Find article URLs'] as $locale=>$label) {
    $language = new Language($locale);
    $language->load('plg_content_bredcshortlinks', JPATH_PLUGINS.'/content/bredcshortlinks', $locale, true, false);
    if ($language->_('PLG_CONTENT_BREDCSHORTLINKS_SCAN') !== $label) throw new RuntimeException($locale);
    // This fixture is shared with the pinned beta 6 package workflow.
    $manifest = simplexml_load_file(JPATH_PLUGINS.'/content/bredcshortlinks/bredcshortlinks.xml');
    if ((string) $manifest->version !== '0.3.0-beta6') {
        $labels = $locale === 'nb-NO'
            ? ['Velg alle', 'Fjern alle valg', 'Slettet', 'Erstatt samsvarende nettadresser', 'Tilknyttede artikler']
            : ['Select all', 'Deselect all', 'Deleted', 'Replace matching URLs', 'Linked articles'];
        foreach (['ALL','CLEAR','DELETED','REPLACE'] as $n=>$key) {
            if ($language->_('PLG_CONTENT_BREDCSHORTLINKS_'.$key) !== $labels[$n]) throw new RuntimeException($key);
        }
        $language->load('com_bredcshortlinks', JPATH_ADMINISTRATOR.'/components/com_bredcshortlinks', $locale, true, false);
        if ($language->_('COM_BREDCSHORTLINKS_ARTICLES') !== $labels[4]) throw new RuntimeException('Usage label');
    }
    echo "PASS installed language $locale\n";
}
