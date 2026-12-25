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
$rows=$db->setQuery("SELECT * FROM #__extensions WHERE element IN ('com_bredcshortlinks','pkg_bredcshortlinks','bredcshortlinks','bredclinkbutton')")->loadObjectList();
$method=new ReflectionMethod($model,'translate');
$method->invokeArgs($model,[&$rows]);
$expected=['component'=>'BREDC Shortlinks','package'=>'BREDC Shortlinks Package','content'=>'Content - BREDC Shortlinks','editors-xtd'=>'Button - BREDC Shortlinks'];
foreach ($rows as $row) {
    echo $row->element.' '.$row->name."\n";
    if ($row->name!==$expected[$row->type==='plugin' ? $row->folder : $row->type] || $row->version!=='0.4.0-beta2') throw new RuntimeException('Unexpected name or version');
    unset($expected[$row->type==='plugin' ? $row->folder : $row->type]);
}
if ($expected) throw new RuntimeException('Missing extension');
echo "PASS Joomla extension names\n";

use Bredc\Component\Bredcshortlinks\Administrator\{Policy,LinkStore};
use Joomla\CMS\Component\ComponentHelper;
function ensure($ok,$what) {
    if (!$ok) throw new RuntimeException($what);
    echo "PASS $what\n";
}
$store=new LinkStore($db);
$owner=(int)$app->getIdentity()->id;
$rules=ComponentHelper::getParams('com_bredcshortlinks');
$rules->set('reserved','reserved');
$rules->set('domains','example.org');
$rules->set('quotas','0:1:1');
$url='https://example.org/test';
ensure($store->create($owner,$url,'reserved')!=='SAVED','reserved');
ensure($store->create($owner,'https://example.net/','')==='INVALID','domain');
ensure($store->create($owner,$url,'',['title'=>'Needle','description'=>'Private'])==='SAVED','create');
ensure($store->create($owner,$url,'second')==='INVALID','quota');
[$items,$total]=$store->listing($owner,'Needle',1,'',['status'=>'active','zero'=>1,'domain'=>'example.org']);
ensure($total===1 && strlen($items[0]->alias)===8,'search filters and defaults');
$link=$items[0];$alias=$link->alias;$id=(int)$link->id;
ensure($store->resolve($alias,false)===$url && $store->resolve($alias,true)===$url && $store->resolve($alias,true)===$url,'head and get');
$row=$store->listing(null,'Needle',1)[0][0];
ensure($row->days[0]===2 && $row->clicks==2 && $row->last_click,'daily and lifetime');
require_once JPATH_PLUGINS.'/content/bredcshortlinks/src/ArticleLinks.php';
$service=new ArticleLinks($db);
ensure(isset($service->permitted($owner,[$id])[$id]),'owner attachment');
try {$service->permitted($owner+1,[$id]);throw new RuntimeException('other owner');} catch (InvalidArgumentException) {}
foreach (['scheduled'=>'starts_at=UTC_TIMESTAMP()+INTERVAL 2 DAY','expired'=>'starts_at=NULL,ends_at=UTC_TIMESTAMP()-INTERVAL 1 DAY','expiring'=>'ends_at=UTC_TIMESTAMP()+INTERVAL 2 DAY','disabled'=>'published=0','blocked'=>'blocked=1'] as $state=>$set) {
    $db->setQuery("UPDATE #__bredcshortlinks_links SET $set WHERE id=$id")->execute();
    ensure($store->listing($owner,'Needle',1,'',['status'=>$state])[1]===1 && ($store->resolve($alias,true)!==null)===($state==='expiring'),$state);
}
ensure(Policy::local('2026-01-01 12:00:00')!=='','timezone');
$db->setQuery("UPDATE #__bredcshortlinks_links SET published=1,blocked=0,ends_at=NULL WHERE id=$id")->execute();
$article=(object)['title'=>'Fixture','alias'=>'fixture','introtext'=>'','fulltext'=>'','created'=>gmdate('Y-m-d H:i:s'),'modified'=>gmdate('Y-m-d H:i:s'),'images'=>'','urls'=>'','attribs'=>'','metadata'=>'','language'=>'*','metakey'=>'','metadesc'=>''];
$db->insertObject('#__content',$article,'id');
$aid=(int)$article->id;
$service->save($aid,$owner,[],[],[$id]);
$service->save($aid,$owner,[$url=>'']);
ensure(count($service->linked($aid))===1,'attach and reuse at quota');
$service->save($aid,$owner,[],[$id]);
ensure(!$service->linked($aid),'detach');
ensure($store->change($owner,$id,'delete','')==='UPDATED','delete');
ensure($store->create($owner,$url,'new')==='INVALID','deletion preserves daily limit');
$rules->set('quotas','');
$service->save($aid,$owner,[$url=>''],[],[],'Suggested');
ensure(array_values($service->linked($aid))[0]->title==='Suggested','article creation with suggested title');
$tags = '{bredcshortlinks id '.$id.' text="Fjord &amp; fjell"}';
ensure(ArticleLinks::render($tags,[$id=>$link],fn($alias)=>'https://example.org/link/'.$alias)
    === '<a href="https://example.org/link/'.$alias.'">Fjord &amp; fjell</a>', 'one level of escaping on public labels');
