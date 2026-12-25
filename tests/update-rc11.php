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
ob_start();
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

$app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById(
    (int)$db->setQuery("SELECT id FROM #__users WHERE username='testoperator'")->loadResult()
));
$element=in_array($argv[1],['componentFail','sharedRepeat','exact','disabled','bridge','unavailable'],true)?'com_bredcshortlinks':'pkg_bredcshortlinks';
$version=match($argv[1]) {'packageFail','packageRecover','componentFail','sharedRepeat','exact','disabled','bridge','unavailable','repeat'=>'0.3.0','next'=>'0.3.1',default=>'0.3.0-RC11'};
$eid=(int)$db->setQuery("SELECT extension_id FROM #__extensions WHERE element='$element'")->loadResult();
if (!$eid) throw new RuntimeException('Missing package');
$model=$app->bootComponent('com_installer')->getMVCFactory()->createModel('Update','Administrator',['ignore_request'=>true]);
$min=in_array($argv[1],['packageFail','packageRecover','componentFail','sharedRepeat','exact','disabled','stable','repeat','bridge','next','unavailable'],true) ? 4 : 3;
$status=static function () use($db,$eid) {
    return $db->setQuery("SELECT s.enabled,s.last_check_timestamp FROM #__update_sites s
        JOIN #__update_sites_extensions x USING(update_site_id) WHERE x.extension_id=$eid")->loadRowList();
};
echo "Discovery mode=$argv[1] min=$min before=".json_encode($status())."\n";
$model->findUpdates($eid, 0, $min);
if (in_array($argv[1],['exact','stable','probe','rc','repeat','sharedRepeat'],true)) {
    foreach ($app->getMessageQueue() as $notice) {
        if ($notice['message']==='JLIB_UPDATER_ERROR_OPEN_UPDATE_SITE') {
            echo "External feed open failed before installation: $argv[1]\n";
            exit(75);
        }
    }
}
echo "After discovery ".json_encode($status())."\n";
$updates=$db->setQuery("SELECT update_id FROM #__updates WHERE extension_id=$eid AND version='$version'")->loadColumn();
if ($argv[1]==='disabled') {
    if ($updates || (int)$status()[0][0]!==0) throw new RuntimeException('Disabled feed offered an update');
    echo "PASS disabled standalone discovery suppressed\n";
    exit;
}
if (in_array($argv[1],['repeat','sharedRepeat'],true)) {
    if ($updates || $db->setQuery("SELECT COUNT(*) FROM #__updates WHERE extension_id=$eid")->loadResult() || (int)($status()[0][0]??0)!==1) throw new RuntimeException('Repeated offer or unavailable site');
    echo "PASS no repeated stable offer\n";
    exit;
}
if ($argv[1]==='unavailable') {
    if ($updates || (int)($status()[0][0] ?? 0)!==1) throw new RuntimeException('Unexpected unavailable-feed state');
    echo "PASS unavailable feed, zero candidates, site remains enabled, messages=".count($app->getMessageQueue())."\n";
    exit;
}
if (in_array($argv[1],['stable','off'],true)) {
    if ($updates) throw new RuntimeException('Opt-out ignored');
    echo "PASS no RC offered for $argv[1]\n";
    exit;
}
echo "Candidates ".count($updates)."\n";
if (count($updates)!==1) {
    foreach ($app->getMessageQueue() as $message) echo $message['type'].": ".strip_tags($message['message'])."\n";
    throw new RuntimeException("Expected one candidate for $element $version");
}
if ($argv[1]==='probe') {
    $db->setQuery("DELETE FROM #__updates WHERE extension_id=$eid AND update_id=".(int)$updates[0])->execute();
    echo "PASS independent RC discovery\n";
    exit;
}
if (in_array($argv[1],['componentFail','packageFail'],true)) {
    $app->getMessageQueue(true);
    touch('../detail-down');
    try {
        $model->update($updates,$min);
    } finally {
        unlink('../detail-down');
    }
    $messages=array_column($app->getMessageQueue(),'message');
    if ($model->getState('result') || !in_array('COM_INSTALLER_INVALID_EXTENSION_UPDATE',$messages,true)) {
        print_r($messages);
        throw new RuntimeException('Expected missing download URL after detail outage');
    }
    echo "PASS detail failure after discovery $element\n";
    exit;
}
if ($argv[1]==='packageRecover') {
    $db->setQuery("UPDATE #__update_sites SET location='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml' WHERE location='https://127.0.0.1:8785/stable/package-updates.xml'")->execute();
    if ($db->getAffectedRows()!==1) throw new RuntimeException('Package mapping');
}
if ($argv[1]==='exact') {
    // Retain discovered local update details, expose the real legacy URL to installer ownership logic.
    $db->setQuery("UPDATE #__update_sites SET location='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml' WHERE location='https://127.0.0.1:8785/stable/updates.xml'")->execute();
    if ($db->getAffectedRows()!==1) throw new RuntimeException('Legacy mapping');
}
if (in_array($argv[1],['exact','packageRecover'],true)) file_put_contents('../install-count',"start\n",FILE_APPEND);
$model->update($updates,$min);
if (!$model->getState("result")) {
    print_r($app->getMessageQueue());
    throw new RuntimeException('Staged update failed');
}
echo "PASS Joomla $element update to $version\n";
