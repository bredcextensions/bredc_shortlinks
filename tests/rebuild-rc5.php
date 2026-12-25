<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// CLI only, from a disposable Joomla root created by shortlinks-beta6.yml.
use Joomla\CMS\Factory;
use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Language;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;

if (PHP_SAPI !== 'cli' || !getenv('RUNNER_TEMP') || getcwd() !== getenv('RUNNER_TEMP') . '/site') exit(1);
define('_JEXEC', 1);
define('JPATH_BASE', getcwd().'/administrator');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
$container = Factory::getContainer();
foreach (['session','session.web',Joomla\Session\SessionInterface::class,
    Joomla\Session\Session::class,Joomla\CMS\Session\Session::class] as $alias) {
    $container->alias($alias, 'session.web.administrator');
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/administrator/';
$app = Factory::$application = $container->get(AdministratorApplication::class);
$app->createExtensionNamespaceMap();
$db = $container->get(DatabaseInterface::class);
if ($db->getPrefix() !== 'qa_') throw new RuntimeException('Wrong test database');

$app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById(
    (int)$db->setQuery("SELECT id FROM #__users WHERE username='testoperator'")->loadResult()
));

$app->loadLanguage();
$app->loadDocument();
$model=$app->bootComponent('com_installer')->getMVCFactory()->createModel('Updatesites','Administrator',['ignore_request'=>true]);
$model->setCurrentUser($app->getIdentity());
$component = ($argv[1] ?? '') === 'component';
$element = $component ? 'com_bredcshortlinks' : 'pkg_bredcshortlinks';
$url = $component ? 'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml' : 'https://127.0.0.1:8785/package.xml';
$find = static function () use ($db,$element,$url) {
    $sites=$db->setQuery("SELECT s.update_site_id AS id,s.enabled,e.element,
        (SELECT COUNT(*) FROM #__update_sites_extensions y WHERE y.update_site_id=s.update_site_id) AS owners
        FROM #__update_sites s JOIN #__update_sites_extensions x USING(update_site_id)
        JOIN #__extensions e USING(extension_id) WHERE s.location=".$db->quote($url))->loadObjectList();
    if (count($sites)!==1 || $sites[0]->element!==$element || (int)$sites[0]->owners!==1) {
        throw new RuntimeException('Not a dedicated Shortlinks registration');
    }
    return $sites[0];
};
$before=$find();
if ($component && $before->enabled) {
    $ids=[(int)$before->id];
    if (!$model->publish($ids,0)) throw new RuntimeException('Initial opt-out failed');
}
if ($find()->enabled) throw new RuntimeException('Expected disabled site before rebuild');
$model->rebuild();
foreach ($app->getMessageQueue() as $message) {
    echo $message['message']."\n";
    if ($message['type']==='error') throw new RuntimeException('Rebuild failed');
}

$after=$find();
echo "NATIVE REBUILD $element enabled=".(int)$after->enabled."\n";
if ($after->enabled) {
    $ids=[(int)$after->id];
    if (!$model->publish($ids,0)) throw new RuntimeException('Could not reapply opt-out');
}
if ($find()->enabled) throw new RuntimeException('Opt-out recovery failed');
echo "PASS explicit opt-out recovery $element\n";
