<?php
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key) { return $GLOBALS['lang'][$key] ?? $key; }
    }
}
namespace Joomla\CMS\Uri { class Uri { public static function base(){return '/';} } }
namespace Joomla\CMS\HTML { class HTMLHelper { public static function _($key){return '';} } }
namespace {
    define('_JEXEC', 1);
    define('SOURCE_ROOT', __DIR__ . '/../src');
    define('JPATH_SITE', sys_get_temp_dir() . '/bsl-' . bin2hex(random_bytes(8)));
    $dir = JPATH_SITE . '/components/com_bredcshortlinks/tmpl/links';
    mkdir($dir, 0700, true);
    foreach (['default.php', 'rows.php'] as $file) copy(SOURCE_ROOT . '/site/tmpl/links/' . $file, $dir . '/' . $file);
    register_shutdown_function(static function () use ($dir) {
        unlink($dir . '/rows.php');
        unlink($dir . '/default.php');
        for ($i = 0; $i < 5; $i++) { rmdir($dir); $dir = dirname($dir); }
    });
    $lang = parse_ini_file(SOURCE_ROOT . (isset($argv[3]) ? '/admin/' : '/site/') . 'language/' . ($argv[1] ?? 'en-GB') . '/com_bredcshortlinks.ini', false, INI_SCANNER_RAW);
    class Fixture {
        function shortUrl($alias){return 'https://example.org/link/' . $alias;}
        function render($canDelete, $admin) {
            $page = $pages = $total = 1;
            $search = '';
            $base = 'index.php?option=com_bredcshortlinks';
            $action = '/index.php';
            $canEdit = true;
            $items = [(object) ['alias'=>'sample', 'id'=>7, 'destination'=>'https://example.org/guide?x=1&y=2',
                'clicks'=>42, 'published'=>1, 'blocked'=>(int) isset($GLOBALS['argv'][4]), 'created'=>'2026-12-12', 'owner_id'=>2, 'owner_username'=>isset($GLOBALS['argv'][4]) ? null : 'demo&user']];
            require SOURCE_ROOT . '/admin/tmpl/links/default.php';
        }
    }
    echo '<!doctype html><meta charset="utf-8"><style>', file_get_contents(SOURCE_ROOT.'/media/dashboard.css'), '</style>';
    foreach (['qrcode','dashboard'] as $file) {
        echo '<script>', file_get_contents(SOURCE_ROOT.'/media/'.$file.'.js'), '</script>';
    }
    (new Fixture())->render(isset($argv[2]),isset($argv[3]));
}
