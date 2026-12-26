<?php
// SPDX-License-Identifier: GPL-2.0-or-later
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class pkg_bredcshortlinksInstallerScript
{
    private const LEGACY = 'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml';
    private const TARGET = 'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/package-updates.xml';

    private array $prior = [];

    public function preflight($type, $parent): bool
    {
        if (in_array($type, ['install', 'update'], true)
            && (string) ($parent->getManifest()->updateservers->server ?? '') === self::TARGET
            && preg_match('/^\d+\.\d+\.\d+$/D', (string) $parent->getManifest()->version)) {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            // Stop before Joomla can attach this package to an unrelated or ambiguous feed.
            $targets = $db->setQuery("SELECT s.update_site_id,s.type,e.element,e.type AS extension_type
                FROM #__update_sites s LEFT JOIN #__update_sites_extensions x USING(update_site_id)
                LEFT JOIN #__extensions e USING(extension_id)
                WHERE s.location=" . $db->quote(self::TARGET))->loadObjectList();
            $oldCount = $db->setQuery("SELECT COUNT(*) FROM #__update_sites s
                JOIN #__update_sites_extensions x USING(update_site_id)
                JOIN #__extensions e USING(extension_id)
                WHERE e.element='com_bredcshortlinks' AND e.type='component' AND s.location="
                . $db->quote(self::LEGACY))->loadResult();
            if ((int) $oldCount > 1 || count($targets) > 1 || ($targets && (
                $targets[0]->type !== 'extension' || $targets[0]->element !== 'pkg_bredcshortlinks'
                || $targets[0]->extension_type !== 'package'))) {
                Factory::getApplication()->enqueueMessage(
                    'Shortlinks update site conflict. Review duplicate or shared package registrations before installation.',
                    'error'
                );
                return false;
            }
            $this->prior = $db->setQuery('SELECT location,enabled FROM #__update_sites WHERE location IN ('
                . $db->quote(self::LEGACY) . ',' . $db->quote(self::TARGET) . ')')->loadAssocList('location', 'enabled');
        }
        return true;
    }

    // Release packaging opts in only when a verified package feed is declared.
    public function postflight($type, $parent): bool
    {
        if (!in_array($type, ['install', 'update'], true)) {
            return true;
        }
        $xml = $parent->getManifest();
        if ((string)$xml->version === '0.4.0-RC1' && (string)($xml->updateservers->server ?? '') === self::TARGET) {
            $this->retireDuplicate(Factory::getContainer()->get(DatabaseInterface::class));
            return true;
        }
        if ((string) ($xml->updateservers->server ?? '') !== self::TARGET
            || !preg_match('/^\d+\.\d+\.\d+$/D', (string) $xml->version)) {
            return true;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $db->transactionStart();
        try {
            $this->transfer($db);
            $db->transactionCommit();
        } catch (Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
        return true;
    }

    // RC upgrades may retire an existing redundant feed, never create or enable one.
    private function retireDuplicate(DatabaseInterface $db): void
    {
        $db->transactionStart(true);
        try {
            $locations = $db->quote(self::LEGACY).','.$db->quote(self::TARGET);
            $rows = $db->setQuery("SELECT s.update_site_id,s.location,s.enabled,s.type,s.extra_query,
                e.extension_id,e.package_id,e.element,e.type AS kind
                FROM #__update_sites s
                LEFT JOIN #__update_sites_extensions m ON m.update_site_id=s.update_site_id
                LEFT JOIN #__extensions e ON e.extension_id=m.extension_id
                WHERE s.location IN ($locations) OR e.element IN ('com_bredcshortlinks','pkg_bredcshortlinks')
                FOR UPDATE")->loadObjectList();
            $feeds = array_column($rows,null,'location');
            $old = $feeds[self::LEGACY] ?? null;
            $pkg = $feeds[self::TARGET] ?? null;
            if (count($rows) === 2 && $old && $pkg && $old->enabled && $pkg->enabled
                && $old->type === 'extension' && $pkg->type === 'extension'
                && empty($old->extra_query) && empty($pkg->extra_query)
                && $old->kind === 'component' && $old->element === 'com_bredcshortlinks'
                && $pkg->kind === 'package' && $pkg->element === 'pkg_bredcshortlinks'
                && (int)$old->package_id === (int)$pkg->extension_id) {
                $db->setQuery('UPDATE #__update_sites SET enabled=0 WHERE update_site_id='.(int)$old->update_site_id)->execute();
            }
            $db->transactionCommit(true);
        } catch (Throwable $e) {
            $db->transactionRollback(true);
            throw $e;
        }
    }

    private function transfer(DatabaseInterface $db): void
    {
        $pair = $db->setQuery("SELECT c.extension_id AS child, p.extension_id AS pkg
            FROM #__extensions c JOIN #__extensions p ON c.package_id=p.extension_id
            WHERE c.type='component' AND c.element='com_bredcshortlinks'
            AND p.type='package' AND p.element='pkg_bredcshortlinks' FOR UPDATE")->loadObject();
        if (!$pair) {
            throw new RuntimeException('Shortlinks package ownership is missing.');
        }
        $child = (int) $pair->child;
        $pkg = (int) $pair->pkg;
        $target = $db->quote(self::TARGET);
        $rows = $db->setQuery("SELECT s.update_site_id AS id,s.location,s.enabled,s.type,x.extension_id AS owner,
            (SELECT COUNT(*) FROM #__update_sites_extensions m WHERE m.update_site_id=s.update_site_id) AS owners
            FROM #__update_sites s LEFT JOIN #__update_sites_extensions x USING(update_site_id)
            WHERE x.extension_id IN ($child,$pkg) OR s.location=$target FOR UPDATE")->loadObjectList();
        $legacy = [];
        $new = [];
        $custom = false;
        foreach ($rows as $row) {
            if ($row->location === self::TARGET) {
                if ((int) $row->owner !== $pkg || (int) $row->owners !== 1 || $row->type !== 'extension') {
                    throw new RuntimeException('Shortlinks package feed ownership changed during installation.');
                }
                $new[] = $row;
            } elseif ((int) $row->owner === $child && $row->location === self::LEGACY
                && (int) $row->owners === 1 && $row->type === 'extension') {
                $legacy[] = $row;
            } else {
                $custom = true;
            }
        }
        if (count($new) > 1 || count($legacy) > 1) {
            throw new RuntimeException('Ambiguous Shortlinks update sites.');
        }
        $old = $legacy[0] ?? null;
        $feed = $new[0] ?? null;
        if (!$feed) {
            // Joomla can register manifest feeds after the installer hook.
            $site = (object) ['name'=>'BREDC Shortlinks Package', 'type'=>'extension',
                'location'=>self::TARGET, 'enabled'=>(int) (!$custom && (!$old || $old->enabled))];
            $db->insertObject('#__update_sites', $site, 'update_site_id');
            $map = (object) ['extension_id'=>$pkg, 'update_site_id'=>$site->update_site_id];
            $db->insertObject('#__update_sites_extensions', $map);
            $feed = (object) ['id'=>$site->update_site_id, 'enabled'=>$site->enabled];
        }
        if ($custom || (isset($this->prior[self::TARGET]) && !$this->prior[self::TARGET])
            || ($old && !$old->enabled && !isset($this->prior[self::TARGET]))) {
            $db->setQuery('UPDATE #__update_sites SET enabled=0 WHERE update_site_id=' . (int) $feed->id)->execute();
        } elseif ($old && $old->enabled && $feed->enabled) {
            $db->setQuery('UPDATE #__update_sites SET enabled=0 WHERE update_site_id=' . (int) $old->id)->execute();
        }
    }
}
