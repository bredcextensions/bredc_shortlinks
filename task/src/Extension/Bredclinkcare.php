<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Plugin\Task\Bredclinkcare\Extension;
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\SubscriberInterface;

final class Bredclinkcare extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    protected $autoloadLanguage = true;
    private const TASKS_MAP = [
        'bredclinkcare.statistics' => [
            'langConstPrefix'=>'PLG_TASK_BREDCLINKCARE',
            'method'=>'maintain',
        ],
    ];

    public static function getSubscribedEvents(): array
    {
        return ['onTaskOptionsList'=>'advertiseRoutines','onExecuteTask'=>'standardRoutineHandler'];
    }

    private function maintain(ExecuteTaskEvent $event): int
    {
        if (!ComponentHelper::isEnabled('com_bredcshortlinks')) {
            return Status::KNOCKOUT;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $keep = max(30,min(3650,(int)ComponentHelper::getParams('com_bredcshortlinks')->get('history',365)));
        $db->setQuery("DELETE FROM #__bredcshortlinks_daily WHERE day_utc<=UTC_DATE()-INTERVAL $keep DAY ORDER BY day_utc,link_id LIMIT 500")->execute();
        $daily = $db->getAffectedRows();
        $db->setQuery("DELETE FROM #__bredcshortlinks_removed WHERE day_utc<UTC_DATE() ORDER BY day_utc,owner_id LIMIT 500")->execute();
        $this->logTask('Expired daily counts: '.$daily.'. Obsolete quota entries: '.$db->getAffectedRows());
        return Status::OK;
    }
}
