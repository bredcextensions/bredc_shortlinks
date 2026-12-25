<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

final class PastedReferences
{
    public static function count(object $db, string $alias, array $routes, int $id, array $seen, string $basePath = ''): int
    {
        $sql = "SELECT id,body FROM (SELECT id,CONCAT_WS(' ',introtext,`fulltext`) AS body
            FROM #__content WHERE state<>-2) candidates WHERE LOCATE(" . $db->quote($alias)
            . ", body) OR LOCATE('{bredcshortlinks', body)";
        $db->setQuery($sql);
        $count = 0;
        foreach ($db->getIterator() as $article) {
            if (isset($seen[$article->id])) continue;
            foreach ($routes as $route) {
                if (self::matches($article->body, $route, $id, $basePath)) {
                    ++$count;
                    break;
                }
            }
        }
        return $count;
    }

    // Advisory only. Never attach links to an article based on pasted HTML.
    public static function matches(string $html, string $url, int $id, string $basePath = ''): bool
    {
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = preg_replace('~[.]html$~i', '', $url);
        $relative = preg_replace('~^https?://[^/]+~i', '', $url);
        $route = preg_quote($relative, '~');
        $base = '/' . trim($basePath, '/') . '/';
        $local = $base !== '//' && str_starts_with($relative, $base)
            ? '|' . preg_quote(substr($relative, strlen($base)), '~') : '';
        $absolute = preg_quote($url, '~');
        return preg_match('~(?:^|[\s>"\'(=])(?:' . $absolute . '|' . $route . '|' . ltrim($route, '/') . $local
            . ')(?:[.]html)?(?=$|[\s<>"\'?#&),])|\{bredcshortlinks\s+id\s+' . $id . '(?:\s+text="[^"{}<>]{1,240}")?\}~iu', $text) === 1;
    }
}
