<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Token;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

final readonly class MemberAccess
{
    public function __construct(private ConnectionPool $pool) {}

    public static function owner(ServerRequestInterface $request): ?int
    {
        $user = $request->getAttribute('frontend.user');
        if (!$user instanceof FrontendUserAuthentication || !$user->getUserId()
            || $user->getSession()->getUserId() !== $user->getUserId() || $user->getSession()->isNew()) {
            return null;
        }
        return $user->getUserId();
    }

    public function eligible(Site $site, int $owner): bool
    {
        if ($owner < 1) {
            return false;
        }
        $settings = $site->getSettings();
        $filters = ['uid' => $owner];
        $folder = (int)$settings->get('openData.memberStoragePid');
        if ($folder > 0) {
            $filters['pid'] = $folder;
        }
        if ($settings->get('openData.requireConfirmedRegistration')) {
            if (!isset($GLOBALS['TCA']['fe_users']['columns']['tx_femanager_confirmedbyuser'])) {
                return false;
            }
            $filters['tx_femanager_confirmedbyuser'] = 1;
        }
        // TYPO3 adds deleted, disabled, start and end time restrictions for fe_users.
        return (bool)$this->pool->getConnectionForTable('fe_users')->select(['uid'], 'fe_users', $filters)->fetchOne();
    }
}
