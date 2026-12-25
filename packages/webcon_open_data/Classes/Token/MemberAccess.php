<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Token;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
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

    public static function isDemo(Site $site, int $owner): bool
    {
        return $owner > 0 && $owner === (int)$site->getSettings()->get('openData.demoMemberUid', 0);
    }

    /** Called only after owner() verified the established frontend session. */
    public static function sessionScope(ServerRequestInterface $request, Site $site, int $owner): string
    {
        if (!self::isDemo($site, $owner)) {
            return '';
        }
        $identifier = $request->getAttribute('frontend.user')?->getSession()->getIdentifier() ?? '';
        if ($identifier === '') {
            throw new \RuntimeException('Missing demo session.');
        }
        return hash('sha256', $identifier);
    }

    public function eligible(Site $site, int $owner): bool
    {
        if ($owner < 1) {
            return false;
        }
        $settings = $site->getSettings();
        $filters = ['uid' => $owner];
        $folder = (int)$settings->get('openData.memberStoragePid');
        $slug = trim((string)$settings->get('openData.memberStorageSlug', ''));
        if ($slug !== '') {
            // Folder IDs can differ across installations. Never relax the scope on a failed lookup.
            $folders = $this->pool->getConnectionForTable('pages')->select(
                ['uid'],
                'pages',
                [
                    'pid' => $site->getRootPageId(),
                    'slug' => $slug,
                    'doktype' => PageRepository::DOKTYPE_SYSFOLDER,
                    'sys_language_uid' => 0,
                    't3ver_wsid' => 0,
                ],
                [],
                [],
                2,
            )->fetchFirstColumn();
            if (count($folders) !== 1 || ($folder > 0 && $folder !== (int)$folders[0])) {
                return false;
            }
            $folder = (int)$folders[0];
        }
        if ($folder > 0) {
            $filters['pid'] = $folder;
        }
        if (!self::isDemo($site, $owner) && $settings->get('openData.requireConfirmedRegistration')) {
            if (!isset($GLOBALS['TCA']['fe_users']['columns']['tx_femanager_confirmedbyuser'])) {
                return false;
            }
            $filters['tx_femanager_confirmedbyuser'] = 1;
        }
        // TYPO3 adds deleted, disabled, start and end time restrictions for fe_users.
        return (bool)$this->pool->getConnectionForTable('fe_users')->select(['uid'], 'fe_users', $filters)->fetchOne();
    }
}
