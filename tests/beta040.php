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
    if ($row->name!==$expected[$row->type==='plugin' ? $row->folder : $row->type] || $row->version!=='0.4.0-RC2') throw new RuntimeException('Unexpected name or version');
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
$rev=(int)$db->setQuery("SELECT edit_revision FROM #__bredcshortlinks_links WHERE id=$id")->loadResult();
ensure($store->recycle($owner,$id,$rev,false)==='UPDATED','trash');
ensure(!$store->resolve($alias,true) && count($store->trashPage($owner,0))===1,'trash visibility');
ensure($store->recycle($owner+1,$id,$rev+1,true)==='UNCHANGED','wrong owner');
ensure($store->recycle($owner,$id,$rev,true)==='UNCHANGED','stale restore');
ensure($store->recycle($owner,$id,$rev+1,true)==='UPDATED','restore');
ensure(!$store->resolve($alias,true) && $db->setQuery("SELECT destination FROM #__bredcshortlinks_links WHERE id=$id AND published=0 AND deleted=0 AND clicks>=2")->loadResult()===$url,'disabled with history');
ensure($store->recycle(null,$id,$rev+2,false)==='UPDATED','admin trash');
ensure($store->create($owner,$url,'new')==='INVALID','deletion preserves daily limit');
$rules->set('quotas','');
ensure($store->create($owner,$url,$alias)==='TAKEN','reserved trash alias');
$service->save($aid,$owner,[$url=>''],[],[],'Suggested');
ensure(array_values($service->linked($aid))[0]->title==='Suggested','article creation with suggested title');
$tags = '{bredcshortlinks id '.$id.' text="Fjord &amp; fjell"}';
ensure(ArticleLinks::render($tags,[$id=>$link],fn($alias)=>'https://example.org/link/'.$alias)
    === '<a href="https://example.org/link/'.$alias.'">Fjord &amp; fjell</a>', 'one level of escaping on public labels');

use Bredc\Component\Bredcshortlinks\Administrator\Batch;
$batch=new Batch($db);
$member=new class($owner) {
    public bool $edit=true;
    public function __construct(public int $id) {}
    public function authorise($right,$component) {
        return $component==='com_bredcshortlinks' && ($right==='core.create'||($right==='core.edit.own' && $this->edit));
    }
};
$admin=$app->getIdentity();
$ids=[];
for ($i=0;$i<14;$i++) {
    $row=(object)['title'=>$i===0?'=1+1':'Ålesund, "Vest"','description'=>'DO NOT EXPORT',
        'alias'=>sprintf('bulk-%02d',$i),'destination'=>'https://example.org/bulk/'.$i,'owner_id'=>$i===13?$owner+1:$owner,
        'blocked'=>(int)($i===12),'published'=>(int)($i!==11),'created'=>gmdate('Y-m-d H:i:s')];
    $db->insertObject('#__bredcshortlinks_links',$row,'id');
    $ids[]=(int)$row->id;
}
$filters=['sort'=>'alias','status'=>'active','domain'=>'example.org','zero'=>1];
$stream=fopen('php://temp','w+b');
Batch::csv($stream,$store->exportRows($owner,'bulk-','',$filters),false,fn($a)=>'https://example.org/link/'.$a);
rewind($stream);
$bytes=stream_get_contents($stream);
ensure(str_starts_with($bytes,"\xEF\xBB\xBF") && str_contains($bytes,"'=1+1") && str_contains($bytes,'Ålesund, ""Vest""')
    && !str_contains($bytes,'DO NOT EXPORT') && !str_contains($bytes,'Owner ID')
    && !str_contains($bytes,'bulk-13') && substr_count($bytes,"\r\n")===12,'filtered UTF-8 CSV across pages, formula protection and scope');
ensure(count(iterator_to_array($store->exportRows(null,'bulk-','',$filters),false))===12,'administrator CSV scope');
ensure(count(iterator_to_array($store->exportRows(null,'Suggested','used',[]),false))===1,'article usage export');
[$out,$undo,$inverse]=$batch->apply($member,false,'disable',array_fill_keys([$ids[0],$ids[1],$ids[11],$ids[12],$ids[13],$id],0));
ensure(array_values($out)===['UPDATED','UPDATED','UNCHANGED','DENIED','DENIED','DENIED'] && count($undo)===2,'mixed results including deleted, blocked and other owner');
$store->change($owner,$ids[1],'edit','https://example.org/revised');
ensure(array_values($batch->apply($member,false,$inverse,$undo)[0])===['UPDATED','STALE'],'conditional undo preserves later edit');
ensure($batch->apply($member,false,$inverse,$undo)[0][$ids[0]]==='STALE','undo replay refused');
$member->edit=false;
ensure($batch->apply($member,false,'disable',[$ids[2]=>0])[0][$ids[2]]==='DENIED','revoked edit own');
$member->edit=true;
ensure($batch->apply($member,false,'block',[$ids[2]=>0])[0][$ids[2]]==='DENIED','administrator only');
[$out,$undo,$inverse]=$batch->apply($admin,true,'block',[$ids[2]=>0,$ids[13]=>0]);
ensure(array_values($out)===['UPDATED','UPDATED'] && $inverse==='unblock','admin block');
ensure(array_values($batch->apply($admin,true,$inverse,$undo)[0])===['UPDATED','UPDATED'],'admin unblock');
$store->resolve('bulk-03',true);
ensure($batch->apply($member,false,'disable',[$ids[3]=>0])[0][$ids[3]]==='UPDATED','click does not invalidate selection');
foreach ([['delete',[$id=>0]],['disable',[]],['enable',array_fill(1,101,0)]] as [$op,$selection]) {
    try {$batch->apply($admin,true,$op,$selection); throw new RuntimeException('invalid operation accepted');}
    catch (InvalidArgumentException) {}
}
echo "PASS no bulk delete, no empty or oversized batches\n";

$db->setQuery("UPDATE #__bredcshortlinks_links SET ends_at=UTC_TIMESTAMP()+INTERVAL 2 DAY WHERE alias IN ('bulk-00','bulk-11','bulk-12','bulk-13')")->execute();
ensure(!$store->expiring(null),'notices default off');
$rules->set('expiry_notice',1);
ensure(!$store->expiring(null),'outside window');
$rules->set('expiry_notice',3);
ensure(count($store->expiring(null))===2 && array_column($store->expiring($owner),'alias')===['bulk-00'],'notice scope and exclusions');
$rules->set('expiry_notice',0);
$rules->set('quotas','0:1:0');
ensure($store->recycle(null,$id,$rev+3,true)==='RESTORE_DENIED','reduced quota');
$rules->set('quotas','');
$db->setQuery("UPDATE #__bredcshortlinks_links SET blocked=1 WHERE id=$id")->execute();
ensure($store->recycle($owner,$id,$rev+3,true)==='UNCHANGED','blocked restore denied');
ensure($store->recycle(null,$id,$rev+3,true)==='UPDATED','admin restore blocked');
ensure((int)$db->setQuery("SELECT blocked FROM #__bredcshortlinks_links WHERE id=$id AND published=0")->loadResult()===1,'block preserved');
for ($i=0;$i<42;$i++) {
    $db->setQuery("INSERT INTO #__bredcshortlinks_links(owner_id,alias,destination,created,deleted,published) VALUES($owner,'trash-$i','https://example.org/',UTC_TIMESTAMP(),1,0)")->execute();
}
$cursor=0;
$seen=[];
do {
    $page=$store->trashPage($owner,$cursor);
    $part=array_column(array_slice($page,0,20),'id');
    $seen=array_merge($seen,$part);
    $cursor=(int)end($part);
} while(count($page)>20);
ensure(count($seen)===42 && count(array_unique($seen))===42,'trash pagination');
$taskRow=$db->setQuery("SELECT enabled,package_id FROM #__extensions WHERE folder='task' AND element='bredclinkcare'")->loadObject();
ensure($taskRow && !$taskRow->enabled && $taskRow->package_id,'task disabled and packaged');
$db->setQuery("UPDATE #__extensions SET enabled=1 WHERE folder='task' AND element='bredclinkcare'")->execute();
$db->setQuery("INSERT INTO #__bredcshortlinks_daily VALUES($id,UTC_DATE()-INTERVAL 365 DAY,8),($id,UTC_DATE()-INTERVAL 364 DAY,9)")->execute();
$db->setQuery("INSERT INTO #__bredcshortlinks_removed VALUES($owner,UTC_DATE()-INTERVAL 1 DAY,1),($owner,UTC_DATE(),1)")->execute();
$app->bootComponent('com_scheduler');
$plugin=$app->bootPlugin('bredclinkcare','task');
$task=new Joomla\Component\Scheduler\Administrator\Task\Task((object)['id'=>998,'type'=>'bredclinkcare.statistics','taskOption'=>null,'params'=>'{}','title'=>'Fixture']);
for ($pass=0;$pass<2;$pass++) {
    $event=new Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent('onExecuteTask',['subject'=>$task]);
    $plugin->standardRoutineHandler($event);
    ensure(($event->getResultSnapshot()['status']??-1)===0,'scheduler callback');
}
ensure((int)$db->setQuery("SELECT SUM(hits) FROM #__bredcshortlinks_daily WHERE link_id=$id AND day_utc<UTC_DATE()")->loadResult()===9,'retention boundary');
ensure((int)$db->setQuery("SELECT COUNT(*) FROM #__bredcshortlinks_removed WHERE owner_id=$owner AND day_utc=UTC_DATE()")->loadResult()===1,'current quota preserved');
ensure(count($store->trashPage($owner,0))===21,'trash retained');

if (getenv('RC_MEMBER_FIXTURE')==='1') {
    // Disposable site only. Registered users can edit their own articles and create shortlinks.
    foreach (['com_content'=>'core.edit.own','com_bredcshortlinks'=>'core.create'] as $asset=>$permission) {
        $raw=$db->setQuery("SELECT rules FROM #__assets WHERE name=".$db->quote($asset))->loadResult();
        $acl=json_decode($raw,true) ?: [];
        $acl[$permission][2]=1;
        $db->setQuery("UPDATE #__assets SET rules=".$db->quote(json_encode($acl))." WHERE name=".$db->quote($asset))->execute();
    }
    $fixtures=[];
    foreach (['codemirror','tinymce'] as $editor) {
        $member=(object)['username'=>'member'.$editor,'name'=>'Test Member','email'=>$editor.'@example.org',
            'password'=>Joomla\CMS\User\UserHelper::hashPassword(getenv('MEMBER_PASSWORD')),
            'registerDate'=>gmdate('Y-m-d H:i:s'),'params'=>json_encode(['editor'=>$editor]),'block'=>0,'activation'=>''];
        $db->insertObject('#__users',$member,'id');
        $db->setQuery("INSERT INTO #__user_usergroup_map VALUES ($member->id,2)")->execute();
        $item=$app->bootComponent('com_content')->getMVCFactory()->createTable('Article','Administrator');
        $item->bind(['title'=>'Test '.$editor,'alias'=>'test-'.$editor,'introtext'=>'<p>Fixture text</p>','fulltext'=>'','catid'=>2,
            'state'=>1,'language'=>'*','access'=>1,'created_by'=>$member->id,'created'=>gmdate('Y-m-d H:i:s'),'images'=>'{}','urls'=>'{}','attribs'=>'{}','metadata'=>'{}']);
        if (!$item->check() || !$item->store()) throw new RuntimeException('Member article');
        $db->setQuery("INSERT INTO #__workflow_associations (item_id,stage_id,extension) VALUES ($item->id,1,'com_content.article') ON DUPLICATE KEY UPDATE stage_id=1")->execute();
        ensure($store->create($member->id,'https://example.org/'.$editor,'rc-'.$editor)==='SAVED','member link');
        $linkId=(int)$db->setQuery("SELECT id FROM #__bredcshortlinks_links WHERE alias='rc-$editor'")->loadResult();
        $service->save($item->id,$member->id,[],[],[$linkId]);
        $fixtures[$editor]=[$item->id,$linkId];
    }
    file_put_contents(getenv('RUNNER_TEMP').'/members.json',json_encode($fixtures));
}
