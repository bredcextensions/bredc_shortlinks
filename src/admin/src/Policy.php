<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Component\Bredcshortlinks\Administrator;
defined('_JEXEC') or die;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

final class Policy
{
    public static function option(string $key, $default = '')
    {
        return ComponentHelper::getParams('com_bredcshortlinks')->get($key, $default);
    }

    public static function limit(): int
    {
        return max(1, min(20, (int) self::option('editor_limit', 20)));
    }

    public static function zone(): \DateTimeZone
    {
        return Factory::getApplication()->getIdentity()->getTimezone();
    }

    public static function local(?string $value): string
    {
        return $value ? (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))
            ->setTimezone(self::zone())->format('Y-m-d\TH:i:s') : '';
    }

    public static function metadata($post): array
    {
        $data = ['title'=>trim($post->getString('bsl_title','')), 'description'=>trim($post->getString('bsl_note',''))];
        if (mb_strlen($data['title']) > 160 || mb_strlen($data['description']) > 1000) {
            throw new \InvalidArgumentException();
        }
        foreach (['starts_at','ends_at'] as $field) {
            $value = $post->getString($field, '');
            $data[$field] = null;
            if ($value === '') continue;
            if (strlen($value) === 16) $value .= ':00';
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $value, self::zone());
            if (!$date || $date->format('Y-m-d\TH:i:s') !== $value || (int)$date->format('Y') < 1001) {
                throw new \InvalidArgumentException();
            }
            $data[$field] = gmdate('Y-m-d H:i:s', $date->getTimestamp());
        }
        if ($data['starts_at'] && $data['ends_at'] && $data['starts_at'] >= $data['ends_at']) {
            throw new \InvalidArgumentException();
        }
        return $data;
    }

    public static function allowed(string $url, bool $fallback=false): bool
    {
        if (!LinkRules::validUrl($url)) return false;
        $host = strtolower(rtrim(parse_url($url, PHP_URL_HOST), '.'));
        $domains = self::words('domains');
        if (!$fallback && $domains && !in_array($host,$domains,true)) return false;
        if ($host === strtolower(rtrim(parse_url(Uri::root(), PHP_URL_HOST), '.'))) {
            $path = trim(strtolower(rawurldecode(parse_url($url, PHP_URL_PATH) ?? '')), '/');
            foreach (Factory::getApplication()->getMenu('site')->getItems('component','com_bredcshortlinks') ?: [] as $menu) {
                if (($menu->query['view'] ?? '') !== 'go') continue;
                if (in_array(strtolower($menu->alias), explode('/', $path), true)
                    || preg_match('/[?&]Itemid='.(int)$menu->id.'(?:&|$)/i',rawurldecode($url))) return false;
            }
        }
        return true;
    }

    public static function words(string $key): array
    {
        return preg_split('/[\s,]+/', strtolower((string)self::option($key)), -1, PREG_SPLIT_NO_EMPTY);
    }

    // Called after locking the owner. The smallest positive matching limit wins.
    public static function capacity($db, int $owner, ?array $ownerGroups = null): bool
    {
        $limits = [0,0];
        $groups = $ownerGroups ?? Factory::getApplication()->getIdentity()->getAuthorisedGroups();
        foreach (self::words('quotas') as $rule) {
            if (!preg_match('/^(\d+):(\d+):(\d+)$/D',$rule,$m)) return false;
            if ($m[1] && !in_array((int)$m[1],$groups)) continue;
            foreach ($limits as $i=>$old) {
                $n = (int)$m[$i+2];
                if ($n && (!$old || $n<$old)) $limits[$i]=$n;
            }
        }
        foreach ($limits as $i=>$n) {
            $where = $i ? 'created >= UTC_DATE()' : 'deleted=0';
            if (!$n || ($i && $ownerGroups !== null)) continue;
            if ($i) {
                $db->setQuery('DELETE FROM #__bredcshortlinks_removed WHERE day_utc<UTC_DATE() LIMIT 500')->execute();
                $n -= (int)$db->setQuery("SELECT amount FROM #__bredcshortlinks_removed WHERE owner_id=$owner AND day_utc=UTC_DATE()")->loadResult();
            }
            if ((int)$db->setQuery("SELECT COUNT(*) FROM #__bredcshortlinks_links WHERE owner_id=$owner AND $where")->loadResult() >= $n) return false;
        }
        return true;
    }

    public const STATE = "CASE WHEN blocked=1 THEN 'blocked' WHEN published=0 THEN 'disabled'
        WHEN ends_at<=UTC_TIMESTAMP() THEN 'expired' WHEN starts_at>UTC_TIMESTAMP() THEN 'scheduled'
        WHEN ends_at<=UTC_TIMESTAMP()+INTERVAL 7 DAY THEN 'expiring' ELSE 'active' END";

    public static function available(object $row): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        return empty($row->deleted) && $row->published && !$row->blocked
            && (empty($row->starts_at) || $row->starts_at <= $now)
            && (empty($row->ends_at) || $row->ends_at > $now);
    }
}
