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
$db->transactionStart();
try {
    for ($i=0;$i<25000;$i+=100) {
        $values=[];
        for ($n=$i;$n<$i+100;$n++) {
            $body=match ($n) {
                0,1,2=>'/nb/alternativ/migration-test.html',
                3=>'{bredcshortlinks id 505}',
                4=>'https://other.example/link/migration-test',
                default=>'<h2>Nyheter '.$n.'</h2>'.str_repeat('<p>Read our <a href="/guides/article-'.$n.'">article</a> about Joomla, links and publishing. Ålesund, Norge.</p>',5+($n%40)).($n%100===0?'{bredcshortlinks id 905}':'')
            };
            $state=$n===1?-2:1;
            $values[]="('Case $n','qa-$n','$body','',$state,NOW(),NOW(),'{}','{}','{}','','','{}',901,'*',".(10000+$n).")";
        }
        $db->setQuery("INSERT INTO #__content (title,alias,introtext,`fulltext`,state,created,modified,images,urls,attribs,metakey,metadesc,metadata,created_by,language,id) VALUES ".implode(',',$values))->execute();
    }
    for ($sample=0;$sample<3;$sample++) {
    $start=hrtime(true);
    $hits=\Bredc\Component\Bredcshortlinks\Administrator\PastedReferences::count($db,'migration-test',
        ['https://example.org/link/migration-test','https://example.org/nb/alternativ/migration-test'],505,[10000=>true]);
    printf("Review 25000 articles: %.2f ms, hits=%d\n",(hrtime(true)-$start)/1e6,$hits);
    if ($hits!==2) throw new RuntimeException('Wrong review count');
    }
} finally { $db->transactionRollback(); }
