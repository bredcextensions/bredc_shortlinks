<?php
/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */

namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

final class LinkRules
{
    public static function validAlias(string $alias): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9-]{2,47}$/D', $alias) === 1;
    }

    public static function validUrl(string $url): bool
    {
        if (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)
            || preg_match('/[\x00-\x20\x7f]|%0[ad]/i', $url) || str_contains($url, '\\')) {
            return false;
        }
        $parts = parse_url($url);
        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !empty($parts['host']) && !isset($parts['user'])
            && !str_contains(strtolower(rawurldecode($url)), 'com_bredcshortlinks');
    }
}
