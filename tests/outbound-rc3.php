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
define('JPATH_BASE', getcwd() . ($argv[1]==='admin' ? '/administrator' : ''));
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
$container = Factory::getContainer();
foreach (['session','session.web',Joomla\Session\SessionInterface::class,
    Joomla\Session\Session::class,Joomla\CMS\Session\Session::class] as $alias) {
    $container->alias($alias, $argv[1]==='admin' ? 'session.web.administrator' : 'session.web.site');
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = $argv[1]==='admin' ? '/demo/administrator/' : '/demo/';
$app = Factory::$application = $container->get($argv[1]==='admin' ? \Joomla\CMS\Application\AdministratorApplication::class : SiteApplication::class);
$app->createExtensionNamespaceMap();
$db = $container->get(DatabaseInterface::class);
if ($db->getPrefix() !== 'qa_') throw new RuntimeException('Wrong test database');

$app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById(
    (int)$db->setQuery("SELECT id FROM #__users WHERE username='testoperator'")->loadResult()
));
$app->loadLanguage(new Language($argv[1]==="admin" ? "nb-NO" : "en-GB"));
if (property_exists(Factory::class,'language')) Factory::$language=$app->getLanguage();
if (method_exists(\Joomla\CMS\Language\Text::class,'setLanguage')) \Joomla\CMS\Language\Text::setLanguage($app->getLanguage());
$app->loadDocument();
$app->bootPlugin('bredcshortlinks','content');
$filter=$app->bootPlugin('languagefilter','system');
$filter->onAfterInitialise(new \Joomla\CMS\Event\Application\AfterInitialiseEvent('onAfterInitialise',['subject'=>$app]));
$original=$db->setQuery('SELECT introtext FROM #__content WHERE id=9900')->loadResult();
foreach (['nb-NO'=>'nb/lenke','en-GB'=>'en/link'] as $lang=>$path) {
    $article=$app->bootComponent('com_content')->getMVCFactory()->createTable('Article','Administrator');
    if (!$article->load(9900)) throw new RuntimeException('Missing article');
    $article->language=$lang;
    if (!$article->store() || !$article->load(9900) || $article->language!==$lang || $article->introtext!==$original) throw new RuntimeException('Language round trip');
    $links=(new ArticleLinks($db))->linked(9900);
    if (array_keys($links)!==[505]) throw new RuntimeException('Association changed');
    $form=new Form($argv[1]==='admin'?'com_content.article':'com_content.form');
    $form->load('<form><field name="id" type="hidden"/><field name="language" type="hidden"/></form>');
    $form->setValue('id',null,9900);
    $form->setValue('language',null,$article->language);
    $plugin=$app->bootPlugin('bredcshortlinks','content');
    $plugin->loadLanguage('plg_content_bredcshortlinks',JPATH_PLUGINS.'/content/bredcshortlinks');
    echo "Language ".$app->getLanguage()->getTag()." direct ".$app->getLanguage()->_('PLG_CONTENT_BREDCSHORTLINKS_UNLINKED')." Text ".\Joomla\CMS\Language\Text::_('PLG_CONTENT_BREDCSHORTLINKS_UNLINKED')."\n";
    $field=new \Bredc\Plugin\Content\Bredcshortlinks\Field\LinkedField($form);
    $field->setup(new SimpleXMLElement('<field name="qa" type="linked"/>'),null);
    if (!preg_match('/data-short-url="([^"]+)"/',$field->input,$m)) throw new RuntimeException('Missing editor link');

    $override=($argv[1]==='admin'?JPATH_ADMINISTRATOR.'/templates/atum':JPATH_SITE.'/templates/cassiopeia').'/html/layouts/rc3';
    if (!is_dir($override)) mkdir($override,0755,true);
    file_put_contents($override.'/review.php','<?php defined("_JEXEC") or die; ?><section class="override"><div><?= $displayData->input ?></div></section>');
    $layout=new \Joomla\CMS\Layout\FileLayout('review',$override);
    $markup=$layout->render($field);
    if (!str_contains($markup,'class="override"') || !str_contains($markup,'data-bredc-editor') || !str_contains($markup,'data-unlinked=')) throw new RuntimeException('Override missing controls');
    if ($argv[1]==='admin' && !str_contains($markup,'Disse referansene')) file_put_contents(getenv('RUNNER_TEMP').'/missing-nb','missing');
    foreach (['blocked','deleted'] as $state) {
        $db->setQuery("UPDATE #__bredcshortlinks_links SET $state=1 WHERE id=505")->execute();
        try {
            $fresh=new \Bredc\Plugin\Content\Bredcshortlinks\Field\LinkedField($form);
            $fresh->setup(new SimpleXMLElement('<field name="qa" type="linked"/>'),null);
            $check=$layout->render($fresh);
            if (str_contains($check,'data-short-url=') || str_contains($check,'data-choose') || !str_contains($check,$state==='deleted'?'data-state="deleted"':'data-blocked="1"')) throw new RuntimeException($state);
        } finally {
            $db->setQuery("UPDATE #__bredcshortlinks_links SET $state=0 WHERE id=505")->execute();
        }
    }
    echo "PASS override, blocked and deleted ";
    echo $argv[1]." UI=".$app->getLanguage()->getTag()." article=$lang url=".$m[1]."\n";
    if (isset($argv[2]) && !str_ends_with($m[1],".html")) throw new RuntimeException("Missing suffix");
    $rendered=ArticleLinks::render($article->introtext,$links,fn($alias)=>ArticleLinks::shortUrl($app,$alias,$article->language));
    if (!str_contains($rendered,$m[1]) || !str_contains($rendered,'/demo/literal')) throw new RuntimeException('Tag or literal link changed');
    if (!str_contains($m[1],'/demo/index.php/'.$path.'/migration-test')) throw new RuntimeException('Wrong language');
}
