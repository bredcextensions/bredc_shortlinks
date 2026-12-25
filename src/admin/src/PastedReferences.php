<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

final class PastedReferences
{
    // Advisory only. Never attach links to an article based on pasted HTML.
    public static function matches(string $html, string $url, int $id): bool
    {
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $relative = preg_replace('~^https?://[^/]+~i', '', $url);
        $route = preg_quote($relative, '~');
        $absolute = preg_quote($url, '~');
        return preg_match('~(?:^|[\s>"\'(=])(?:' . $absolute . '|' . $route . '|' . ltrim($route, '/')
            . ')(?=$|[\s<>"\'?#&),])|\{bredcshortlinks\s+id\s+' . $id . '\}~iu', $text) === 1;
    }
}
