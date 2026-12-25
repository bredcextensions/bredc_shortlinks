<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// CLI only, from a disposable Joomla root created by display-names.yml.
use Joomla\CMS\Factory;
use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Language;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;

if (PHP_SAPI !== 'cli' || !getenv('RUNNER_TEMP') || getcwd() !== getenv('RUNNER_TEMP') . '/site') exit(1);
ob_start();
define('_JEXEC', 1);
define('JPATH_BASE', getcwd().'/administrator');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
define('JPATH_COMPONENT', JPATH_ADMINISTRATOR.'/components/com_bredcshortlinks');
define('JPATH_COMPONENT_ADMINISTRATOR',JPATH_COMPONENT);
$_SERVER['REQUEST_METHOD']='POST';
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
$model=$app->bootComponent('com_installer')->getMVCFactory()->createModel('Manage','Administrator',['ignore_request'=>true]);
$rows=$db->setQuery("SELECT * FROM #__extensions WHERE element IN ('com_bredcshortlinks','pkg_bredcshortlinks','bredcshortlinks')")->loadObjectList();
$method=new ReflectionMethod($model,'translate');
$method->invokeArgs($model,[&$rows]);
$expected=['component'=>'BREDC Shortlinks','package'=>'BREDC Shortlinks Package','plugin'=>'Content - BREDC Shortlinks'];
foreach ($rows as $row) {
    echo $row->element.' '.$row->name."\n";
    if ($row->name!==$expected[$row->type] || $row->version!=='0.3.1') throw new RuntimeException('Unexpected name or version');
    unset($expected[$row->type]);
}
if ($expected) throw new RuntimeException('Missing extension');
echo "PASS Joomla extension names\n";
