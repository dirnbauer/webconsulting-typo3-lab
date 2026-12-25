<?php

declare(strict_types=1);

use Webconsulting\SitePackage\Middleware\BasicAuthSafeBackendDenial;
use Webconsulting\SitePackage\Middleware\BasicAuthSafeFrontendEditDenial;
use Webconsulting\SitePackage\Middleware\HomeProposalSwitch;
use Webconsulting\SitePackage\Middleware\MapTile;
use Webconsulting\SitePackage\Middleware\MonitoringReportPrivacy;
use Webconsulting\SitePackage\Middleware\PagePasswordDemo;
use Webconsulting\SitePackage\Middleware\PreserveFrontendEditorSession;
use Webconsulting\SitePackage\Middleware\PublicSitesSearch;
use Webconsulting\SitePackage\Middleware\SplitCombinedSolrTypeFilter;
use Webconsulting\SitePackage\Middleware\TrademarkNotice;

return [
    'frontend' => [
        'webconsulting/site-package/nook-checkout' => [
            'target' => \Webconsulting\SitePackage\Middleware\NookCheckout::class,
            'after' => ['typo3/cms-frontend/page-resolver', 'wapplersystems/commerce/cart'],
            'before' => ['typo3/cms-frontend/prepare-tsfe-rendering'],
        ],
        'webconsulting/site-package/page-password' => [
            'target' => PagePasswordDemo::class,
            'after' => ['typo3/cms-frontend/page-resolver'],
            'before' => ['typo3/cms-frontend/prepare-tsfe-rendering', 'rovitch/quick-auth-middleware'],
        ],
        'webconsulting/site-package/research' => [
            'target' => \Webconsulting\SitePackage\Middleware\ResearchPortal::class,
            'after' => ['typo3/cms-frontend/site'],
            'before' => ['typo3/cms-frontend/page-resolver'],
        ],
        'webconsulting/site-package/map-tile' => [
            'target' => MapTile::class,
            'after' => ['typo3/cms-frontend/site'],
            'before' => ['typo3/cms-frontend/authentication'],
        ],
        'webconsulting/site-package/public-sites' => [
            'target' => PublicSitesSearch::class,
            'after' => ['typo3/cms-frontend/site'],
            'before' => ['typo3/cms-frontend/page-resolver'],
        ],
        'webconsulting/site-package/monitoring-report-privacy' => [
            'target' => MonitoringReportPrivacy::class,
            'after' => ['typo3/cms-core/normalized-params-attribute'],
            'before' => ['typo3/cms-frontend/eid'],
        ],
        'webconsulting/site-package/preserve-frontend-editor-session' => [
            'target' => PreserveFrontendEditorSession::class,
            'after' => [
                'typo3/cms-frontend/backend-user-authentication',
            ],
            'before' => [
                'typo3/cms-workspaces/preview',
                'webconsulting/desiderio-element-library',
                'webconsulting/visual-editor-enhancements/field-options',
            ],
        ],
        // The visual editor iframe uses the frontend stack, including two
        // editing endpoints that return before the page resolver.
        'webconsulting/site-package/basic-auth-safe-frontend-edit-denial' => [
            'target' => BasicAuthSafeFrontendEditDenial::class,
            'after' => [
                'typo3/cms-frontend/backend-user-authentication',
            ],
            'before' => [
                'typo3/cms-frontend/page-resolver',
                'webconsulting/desiderio-element-library',
                'webconsulting/visual-editor-enhancements/field-options',
            ],
        ],
        // Old search links with a combined content-type filter: a redirect,
        // decided from the query string alone, before a page is resolved.
        'webconsulting/site-package/split-combined-solr-type-filter' => [
            'target' => SplitCombinedSolrTypeFilter::class,
            'after' => [
                'typo3/cms-frontend/site',
            ],
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
        ],
        // The TYPO3 trademark notice on every HTML page: innermost, so the
        // content length counts it and the page cache keeps the page without it.
        'webconsulting/site-package/trademark-notice' => [
            'target' => TrademarkNotice::class,
            'after' => [
                'typo3/cms-frontend/content-length-headers',
                'typo3/cms-frontend/shortcut-and-mountpoint-redirect',
            ],
        ],
        // Lab only: the switch between the start page proposals of the
        // Desiderio site (#home=a|b|c). Inside csp-headers, so its inline
        // script gets the request's nonce before the policy is compiled.
        'webconsulting/site-package/home-proposal-switch' => [
            'target' => HomeProposalSwitch::class,
            'after' => [
                'typo3/cms-frontend/content-length-headers',
                'typo3/cms-frontend/csp-headers',
                'typo3/cms-frontend/shortcut-and-mountpoint-redirect',
            ],
        ],
        // EXT:jobapplications takes uploads from anybody and stores them in the
        // public fileadmin. The application form offers no file field.
        'itx/jobapplications/fileupload' => ['disabled' => true],
        'itx/jobapplications/file-revert' => ['disabled' => true],
    ],
    'backend' => [
        // Wraps the authentication and everything after it, and needs the
        // route the routing middleware has resolved.
        'webconsulting/site-package/basic-auth-safe-backend-denial' => [
            'target' => BasicAuthSafeBackendDenial::class,
            'after' => [
                'typo3/cms-backend/backend-routing',
            ],
            'before' => [
                'typo3/cms-backend/authentication',
            ],
        ],
    ],
];
