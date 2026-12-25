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
    public function run(): void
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
        $db->connect();
        $connection = $db->getConnection();
        // MySQL and MariaDB both expose SERVER_STATUS_IN_TRANS in the protocol.
        $idle = match (true) {
            $connection instanceof \mysqli => ($connection->server_status & 1) === 0,
            $connection instanceof \PDO => !$connection->inTransaction(),
            default => false,
        };
        if (!$model instanceof UpdatesitesModel || !$idle) {
            throw new RuntimeException('A dedicated Joomla connection is required.');
        }
        $model->setCurrentUser($user);
        $db->transactionStart();
        try {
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
            $db->transactionCommit();
        } catch (Throwable $error) {
            $db->transactionRollback();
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
