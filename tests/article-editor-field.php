<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Render the installed field code against simulated Joomla services and both INI files.
namespace Joomla\CMS\Uri { class Uri { public static function root() { return "https://example.org/"; } } }
namespace Joomla\Database { interface DatabaseInterface {} }
namespace Joomla\CMS\Form {
    class FormField {
        protected $name = 'jform[bredc_saved]';
        protected $value = [];
        public function __construct(protected object $form) {}
        public function render() { return $this->getInput(); }
    }
}
namespace Joomla\CMS\Language {
    class Text {
        public static array $strings;
        public static function _($key) { return self::$strings[$key] ?? $key; }
    }
}
namespace Joomla\CMS {
    class Factory {
        public static object $fixture;
        public static function getApplication() { return self::$fixture; }
        public static function getContainer() { return self::$fixture; }
    }
}
namespace {
    use Joomla\CMS\Factory;
    use Joomla\CMS\Language\Text;
    use Bredc\Plugin\Content\Bredcshortlinks\Field\LinkedField;
    define('_JEXEC', 1);
    require __DIR__ . '/../article-plugin/src/ArticleLinks.php';
    require __DIR__ . '/../article-plugin/src/Field/LinkedField.php';
    $app = Factory::$fixture = new class implements \Joomla\Database\DatabaseInterface {
        public int $id = 5;
        public int $owner = 5;
        public bool $own = true;
        public function getValue($key) { return 42; }
        public function get($class) { return $this; }
        public function getMenu($client) { return $this; }
        public function getItems(...$args) { return []; }
        public function getIdentity() { return $this; }
        public function getDocument() { return $this; }
        public function getWebAssetManager() { return $this; }
        public function registerAndUseScript(...$args) {}
        public function authorise($right, $asset) {
            return $right === 'core.edit.own' && $asset === 'com_content.article.42' && $this->own;
        }
        public function setQuery($sql) { return $this; }
        public function loadResult() { return $this->owner; }
        public function loadObjectList($key) {
            return [(object) ['alias'=>'sample','destination'=>'https://example.org','id'=>7,
                'clicks'=>12,'published'=>1,'blocked'=>0]];
        }
    };
    $field = new LinkedField($app);
    foreach (['en-GB'=>['Clicks · 12','Copy tag','Insert into article','Unlink on save','Find article URLs','Insert short URL','Select all','Preview replacement','Preview selected','Undo last replacement'],
              'nb-NO'=>['Klikk · 12','Kopier kode','Sett inn i artikkelen','Fjern koblingen ved lagring','Finn nettadresser i artikkelen','Sett inn kort nettadresse','Velg alle','Forhåndsvis erstatning','Forhåndsvis valgte','Angre siste erstatning']] as $lang=>$labels) {
        Text::$strings = parse_ini_file(__DIR__ . "/../article-plugin/language/$lang/plg_content_bredcshortlinks.ini",false,INI_SCANNER_RAW);
        $html = $field->render();
        foreach ($labels as $label) {
            if (!str_contains($html,$label)) throw new \RuntimeException($label);
        }
        echo "PASS $lang controls for own article\n";
    }
    $app->owner = 6;
    if ($field->render() !== '') throw new \RuntimeException('Other author');
    echo "PASS other author hidden\n";
    $app->owner = 5;
    $app->own = false;
    if ($field->render() !== '') throw new \RuntimeException('Missing Edit Own');
    echo "PASS missing Edit Own hidden\n";
}
