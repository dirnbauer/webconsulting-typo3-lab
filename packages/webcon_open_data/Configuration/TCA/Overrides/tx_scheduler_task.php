<?php

declare(strict_types=1);

use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;

defined('TYPO3') or die();

if (isset($GLOBALS['TCA']['tx_scheduler_task']['types'][TableGarbageCollectionTask::class])) {
    $GLOBALS['TCA']['tx_scheduler_task']['types'][TableGarbageCollectionTask::class]['taskOptions']['tables']['tx_webconopendata_token'] = [
        'expireField' => 'expires_at',
    ];
}
