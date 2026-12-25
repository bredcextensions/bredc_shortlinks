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
require_once JPATH_ADMINISTRATOR.'/components/com_bredcshortlinks/src/UpdateSiteRebuild.php';
$guard=new \Bredc\Component\Bredcshortlinks\Administrator\UpdateSiteRebuild();
$signature=static function () use ($db) {
    return $db->setQuery("SELECT s.name,s.type,s.location,s.enabled,s.extra_query,x.extension_id
        FROM #__update_sites s JOIN #__update_sites_extensions x USING(update_site_id)
        WHERE s.update_site_id IN (SELECT y.update_site_id FROM #__update_sites_extensions y
          JOIN #__extensions e USING(extension_id) WHERE e.element IN ('pkg_bredcshortlinks','com_bredcshortlinks'))
        ORDER BY s.location,x.extension_id")->loadRowList();
};
$baseline=$signature();
$originalId=(int)$find()->id;
$review=$guard->preview();
if (!$review['ready'] || !$review['ours'] || $signature()!==$baseline) throw new RuntimeException('Invalid preview');
try {
    $guard->run('stale');
    throw new RuntimeException('Missing stale refusal');
} catch (RuntimeException $e) {
    if ($e->getMessage()!=='Registration review required.') throw $e;
}
if ($signature()!==$baseline || (int)$find()->id!==$originalId) throw new RuntimeException('Review modified state');
echo "PASS preview and stale registration refusal\n";
$db->transactionStart();
try {
    $guard->run($review["revision"]);
    if ((int)$find()->id===$originalId || $signature()!==$baseline) throw new RuntimeException('Nested rebuild did not execute');
} finally {
    $db->transactionRollback();
}
if ((int)$find()->id!==$originalId || $signature()!==$baseline) throw new RuntimeException('Outer rollback failed');
echo "PASS caller transaction retained\n";
foreach ([1,2] as $pass) {
    if ($pass===1) {
        $guard->run($guard->preview()['revision']);
    } else {
        $input=$app->getInput();
        $controller=$app->bootComponent('com_bredcshortlinks')->getMVCFactory()->createController('Display','Administrator',[],$app,$input);
        $_SERVER['REQUEST_METHOD']='POST';
        $input->server->set('REQUEST_METHOD','POST');
        $input->post->set(\Joomla\CMS\Session\Session::getFormToken(),1);
        $session=$app->getSession();
        $operator=$app->getIdentity();
        $limited=new class extends \Joomla\CMS\User\User {
            public function authorise($action, $assetname = null): bool {
                return $assetname==='com_bredcshortlinks';
            }
        };
        $limited->id=950;
        $limited->guest=0;
        $prior=(int)$find()->id;
        $app->loadIdentity($limited);
        try {
            foreach (['updates','recover'] as $task) {
                try {
                    $controller->$task();
                    throw new RuntimeException('Expected limited permission refusal');
                } catch (RuntimeException $e) {
                    if ($e->getCode()!==403) throw $e;
                }
            }
        } finally {
            $app->loadIdentity($operator);
        }
        foreach (['Manager','Administrator'] as $group) {
            $gid=(int)$db->setQuery("SELECT id FROM #__usergroups WHERE title=".$db->quote($group))->loadResult();
            if (!$gid) throw new RuntimeException('Missing Joomla group');
            $record=(object)['name'=>$group,'username'=>'role'.$gid,'email'=>'role'.$gid.'@example.invalid','block'=>1,'params'=>'{}','registerDate'=>gmdate('Y-m-d H:i:s')];
            $db->insertObject('#__users',$record,'id');
            $uid=(int)$record->id;
            $db->setQuery("INSERT INTO #__user_usergroup_map (user_id,group_id) VALUES ($uid,$gid)")->execute();
            try {
                $member=$container->get(UserFactoryInterface::class)->loadUserById($uid);
                if ($member->guest || !in_array($gid,$member->getAuthorisedGroups()) || !$member->authorise('core.login.admin')) throw new RuntimeException('Invalid role fixture');
                $app->loadIdentity($member);
                foreach (['updates','recover'] as $task) {
                    try {
                        $controller->$task();
                        throw new RuntimeException("Expected refusal $group $task");
                    } catch (RuntimeException $e) {
                        if ($e->getCode()!==403) throw $e;
                    }
                }
                if ((int)$find()->id!==$prior || $signature()!==$baseline) throw new RuntimeException('Unexpected role mutation');
                echo "PASS Joomla group $group preview and action refused\n";
            } finally {
                $app->loadIdentity($operator);
                $db->setQuery("DELETE FROM #__user_usergroup_map WHERE user_id=$uid")->execute();
                $db->setQuery("DELETE FROM #__users WHERE id=$uid")->execute();
            }
        }
        $input->post->set('confirmed',1);
        $render=static function () use ($controller,$session) {
            ob_start();
            $controller->updates();
            ob_end_clean();
            return $session->get('bsl.updates.review');
        };
        $expired=$render();
        $expired['expires']=time()-1;
        $session->set('bsl.updates.review',$expired);
        $input->post->set('review',$expired['key']);
        $controller->recover();
        if ($session->get('bsl.updates.review') || (int)$find()->id!==$prior) throw new RuntimeException('Expired review');
        foreach ([0,1] as $confirmed) {
            $idBefore=(int)$find()->id;
            $older=$render();
            ob_start();
            $controller->updates();
            $html=ob_get_clean();
            $key=$session->get('bsl.updates.review')['key'];
            if (!str_contains($html,$key) || (int)$find()->id!==$idBefore) throw new RuntimeException('Review form');
            $input->post->set('confirmed',1);
            $input->post->set('review',$older['key']);
            $controller->recover();
            if ((int)$find()->id!==$idBefore || $session->get('bsl.updates.review')['key']!==$key) throw new RuntimeException('Superseded review');
            $input->post->set('confirmed',$confirmed);
            $input->post->set('review',$key);
            $controller->recover();
            $idAfter=(int)$find()->id;
            if (($idAfter!==$idBefore)!==(bool)$confirmed) throw new RuntimeException('Unexpected confirmation result '.$confirmed);
            $controller->recover();
            if ((int)$find()->id!==$idAfter) throw new RuntimeException('Duplicate rebuild');
        }
        echo "PASS limited operator, expired and superseded reviews\n";
        echo "PASS controller preview, confirmation, execution and replay refusal\n";
    }
    if ($signature()!==$baseline || $find()->enabled) throw new RuntimeException('State changed after rebuild');
    echo "PASS protected rebuild $pass $element\n";
}
$id=(int)$find()->id;
$db->setQuery("UPDATE #__update_sites SET location='https://conflict.invalid/changed.xml' WHERE update_site_id=$id")->execute();
$all=static fn()=>$db->setQuery("SELECT update_site_id,location,enabled FROM #__update_sites ORDER BY update_site_id")->loadRowList();
$original=$all();
try {
    $guard->run();
    throw new RuntimeException('Missing conflict refusal');
} catch (RuntimeException $error) {
    if ($error->getMessage()!=='Review unexpected manifest registrations.') throw $error;
}
if ($all()!==$original) throw new RuntimeException('Conflict rollback incomplete');
$db->setQuery('UPDATE #__update_sites SET location='.$db->quote($url)." WHERE update_site_id=$id")->execute();
if ($signature()!==$baseline) throw new RuntimeException('Mapping rollback incomplete');
echo "PASS conflict rollback $element\n";
