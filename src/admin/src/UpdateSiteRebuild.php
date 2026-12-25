<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Component\Bredcshortlinks\Administrator;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Installer\Administrator\Model\UpdatesitesModel;
use Joomla\Database\DatabaseInterface;
use RuntimeException;
use Throwable;

/**
 * Explicit operator integration. Does not intercept the global Joomla button.
 * Invoke from a dedicated administrator process with a paired backup.
 */
final class UpdateSiteRebuild
{
    public static function allowed(): bool
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        return $app->isClient('administrator') && !$user->guest && $user->id
            && $user->authorise('core.admin', 'com_bredcshortlinks')
            && $user->authorise('core.admin', 'com_installer')
            && $user->authorise('core.edit.state', 'com_installer');
    }

    /** Read-only inventory. Do not expose download keys, full paths or query strings. */
    public function preview(bool $lock = false): array
    {
        if (!self::allowed()) {
            throw new RuntimeException('Administrator access required.', 403);
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $all = $db->setQuery("SELECT s.update_site_id,s.name,s.type,s.location,s.enabled,s.extra_query,
            x.extension_id,e.element,e.type AS kind FROM #__update_sites s
            LEFT JOIN #__update_sites_extensions x USING(update_site_id)
            LEFT JOIN #__extensions e USING(extension_id)
            ORDER BY s.update_site_id,x.extension_id" . ($lock ? ' FOR UPDATE' : ''))->loadObjectList();
        $sites = $locations = [];
        foreach ($all as $row) {
            $id = (int) $row->update_site_id;
            $sites[$id] ??= ['host'=>(string) parse_url($row->location, PHP_URL_HOST),
                'enabled'=>(bool) $row->enabled, 'owners'=>[], 'ours'=>false,
                'standard'=>in_array($row->location, [
                    'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml',
                    'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml',
                ], true)];
            $locations[$row->location][$id] = true;
            if ($row->extension_id) {
                $sites[$id]['owners'][] = $row->element ?: '#' . (int) $row->extension_id;
            }
            if (($row->kind === 'component' && $row->element === 'com_bredcshortlinks')
                || ($row->kind === 'package' && $row->element === 'pkg_bredcshortlinks')) {
                $sites[$id]['ours'] = true;
            }
        }
        $ours = array_filter($sites, static fn ($s) => $s['ours']);
        $ready = $ours && PluginHelper::isEnabled('extension','joomla');
        foreach ($all as $row) {
            if (isset($ours[$row->update_site_id]) && (count($locations[$row->location]) !== 1
                || $row->type !== 'extension' || !str_starts_with($row->location, 'https://')
                || !$ours[$row->update_site_id]['host'])) {
                $ready = false;
            }
        }
        return ['sites'=>$sites, 'ours'=>$ours, 'ready'=>(bool) $ready,
            'revision'=>hash('sha256', serialize($all))];
    }

    public function run(?string $revision = null): void
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        if (!$app->isClient('administrator') || !$user->authorise('core.admin', 'com_installer')
            || !$user->authorise('core.edit.state', 'com_installer')
            || !PluginHelper::isEnabled('extension', 'joomla')) {
            throw new RuntimeException('Update site rebuild prerequisites missing.');
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $model = $app->bootComponent('com_installer')->getMVCFactory()
            ->createModel('Updatesites', 'Administrator', ['ignore_request'=>true]);
        if (!$model instanceof UpdatesitesModel) {
            throw new RuntimeException('Joomla update-sites model unavailable.');
        }
        // Joomla manages transaction nesting. Preserve any caller-owned transaction.
        $model->setCurrentUser($user);
        $db->transactionStart(true);
        try {
            $current = $this->preview(true);
            if (!$current['ready'] || ($revision !== null && !hash_equals($current['revision'], $revision))) {
                throw new RuntimeException('Registration review required.');
            }
            $before = $this->snapshot($db);
            if (!$before) {
                throw new RuntimeException('No Shortlinks registration to preserve.');
            }
            $model->rebuild();
            $after = $this->snapshot($db);
            if (!$after || array_diff_key($after, $before)) {
                throw new RuntimeException('Review unexpected manifest registrations.');
            }
            foreach ($before as $url => $entry) {
                [$site, $owners] = $entry;
                $oldId = (int) $site->update_site_id;
                unset($site->update_site_id);
                $now = $after[$url] ?? null;
                if ($now) {
                    if ($now[1] !== $owners || $now[0]->type !== $site->type
                        || $oldId === (int) $now[0]->update_site_id) {
                        throw new RuntimeException('Rebuilt site ownership is ambiguous.');
                    }
                    $site->update_site_id = (int) $now[0]->update_site_id;
                    $db->updateObject('#__update_sites', $site, 'update_site_id', true);
                } else {
                    if ($db->setQuery('SELECT COUNT(*) FROM #__update_sites WHERE location=' . $db->quote($url)
                        . ' FOR UPDATE')->loadResult()) {
                        throw new RuntimeException('Another extension now owns the location.');
                    }
                    $db->insertObject('#__update_sites', $site, 'update_site_id');
                    foreach ($owners as $owner) {
                        $mapping = (object) ['extension_id'=>$owner, 'update_site_id'=>$site->update_site_id];
                        $db->insertObject('#__update_sites_extensions', $mapping);
                    }
                }
            }
            $verified = $this->snapshot($db);
            if (count($verified) !== count($before)) {
                throw new RuntimeException('Update site count changed.');
            }
            foreach ($before as $url => [$site, $owners]) {
                if (!isset($verified[$url]) || $verified[$url][1] !== $owners || $verified[$url][0] != $site) {
                    throw new RuntimeException('Shortlinks update site verification failed.');
                }
            }
            $db->transactionCommit(true);
        } catch (Throwable $error) {
            $db->transactionRollback(true);
            throw $error;
        }
    }

    private function snapshot(DatabaseInterface $db): array
    {
        $sites = $db->setQuery("SELECT update_site_id,name,type,location,enabled,extra_query
            FROM #__update_sites WHERE update_site_id IN (
              SELECT x.update_site_id FROM #__update_sites_extensions x JOIN #__extensions e USING(extension_id)
              WHERE (e.type='package' AND e.element='pkg_bredcshortlinks')
                 OR (e.type='component' AND e.element='com_bredcshortlinks')
            ) ORDER BY location FOR UPDATE")->loadObjectList();
        $result = [];
        foreach ($sites as $site) {
            $id = (int) $site->update_site_id;
            $url = $site->location;
            $count = $db->setQuery('SELECT COUNT(*) FROM #__update_sites WHERE location=' . $db->quote($url))->loadResult();
            if ((int) $count !== 1 || $site->type !== 'extension' || !str_starts_with($url, 'https://')) {
                throw new RuntimeException('Unsupported or duplicate Shortlinks registration.');
            }
            $ids = $db->setQuery("SELECT extension_id FROM #__update_sites_extensions
                WHERE update_site_id=$id ORDER BY extension_id FOR UPDATE")->loadColumn();
            $result[$url] = [$site, array_map('intval', $ids)];
        }
        return $result;
    }
}
