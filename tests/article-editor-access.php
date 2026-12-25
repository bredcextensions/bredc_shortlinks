<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Standalone test of plugin decisions with simulated Joomla application and form.
namespace Joomla\Event { interface SubscriberInterface {} }
namespace Joomla\Database { trait DatabaseAwareTrait {} }
namespace Joomla\CMS\Component {
    class ComponentHelper {
        public static function isEnabled($name) { return $name === 'com_bredcshortlinks'; }
    }
}
namespace Joomla\CMS\Plugin {
    class CMSPlugin {
        public function __construct(private object $app) {}
        protected function getApplication() { return $this->app; }
        public function loadLanguage(...$args) {}
    }
}
namespace Joomla\CMS\Event\Model {
    class PrepareFormEvent {
        public bool $loaded = false;
        public function getForm() { return $this; }
        public function getName() { return self::$context; } public static string $context='com_content.article';
        public function loadFile($path, $reset) { return $this->loaded = true; }
    }
}
namespace {
    define('_JEXEC', 1);
    define('JPATH_PLUGINS', __DIR__);
    require __DIR__ . '/../article-plugin/src/Extension/Bredcshortlinks.php';
    foreach (['site', 'administrator'] as $client) {
        foreach (["com_content.article","com_content.form"] as $context) { \Joomla\CMS\Event\Model\PrepareFormEvent::$context=$context;
        foreach ([[0,false,false], [32,false,false], [32,true,true]] as [$id,$create,$expected]) {
            $app = new class($client,$id,$create) {
                public function __construct(private string $client, public int $id, private bool $create) {}
                public function isClient($name) { return $name === $this->client; }
                public function getIdentity() { return $this; }
                public function authorise($action,$component) {
                    return $this->create && $action === 'core.create' && $component === 'com_bredcshortlinks';
                }
            };
            $event = new \Joomla\CMS\Event\Model\PrepareFormEvent();
            (new \Bredc\Plugin\Content\Bredcshortlinks\Extension\Bredcshortlinks($app))->prepareForm($event);
            if ($event->loaded !== $expected) throw new \RuntimeException('Incorrect tab visibility');
            echo "PASS $client id=$id create=" . (int) $create . PHP_EOL;
        }
    }
    }
    $languages = [];
    foreach (['en-GB','nb-NO'] as $locale) {
        $ini = parse_ini_file(__DIR__ . "/../article-plugin/language/$locale/plg_content_bredcshortlinks.ini", false, INI_SCANNER_RAW);
        if (!$ini || in_array('', $ini, true)) throw new \RuntimeException($locale);
        $languages[] = array_keys($ini);
    }
    if ($languages[0] !== $languages[1]) throw new \RuntimeException('Language mismatch');
    echo 'PASS language parity ' . count($languages[0]) . PHP_EOL;
}
namespace {
    require __DIR__ . '/../article-plugin/script.php';
    $container = new class {
        public int $writes = 0;
        public function get($class) { return $this; }
        public function setQuery($sql) { return $this; }
        public function execute() { ++$this->writes; }
    };
    \Joomla\CMS\Factory::$container = $container;
    $installer = new \plgContentBredcshortlinksInstallerScript();
    foreach (['update'=>0,'install'=>1,'uninstall'=>1] as $action=>$writes) {
        $installer->postflight($action,null);
        if ($container->writes !== $writes) throw new \RuntimeException($action);
        echo "PASS installer $action\n";
    }
}
namespace Joomla\CMS {
    class Factory {
        public static object $container;
        public static function getContainer() { return self::$container; }
    }
}
