<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Only sitepackage:seed-autotranslate may send this demo to the translator.
// In particular, keep the extension's automatic hooks off unrelated tables
// without a TCA language field (null array keys are deprecated in PHP 8.5).
unset(
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['autotranslate'],
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['autotranslate'],
);

// Keep the compiled Vite manifest as the reliable default. The official
// Vite Asset Collector otherwise enables its development server
// automatically for every DDEV request, even when no Vite process is
// running. Developers can opt into HMR explicitly by providing the URL, for
// example TYPO3_VITE_DEV_SERVER=https://vite-webconsulting-typo3-lab.ddev.site.
// This follows the extension's documented configuration and deliberately
// contains no custom manifest reader or server detection. Collector 2 reads
// both keys once per request (BuildViteContext, stored as the request
// attribute vite.context); an explicit boolean skips its "auto" detection
// through VITE_SERVER_RUNNING and the application context.
$viteDevServerUri = trim((string)getenv('TYPO3_VITE_DEV_SERVER'));
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['vite_asset_collector']['useDevServer']
    = $viteDevServerUri !== '';
if ($viteDevServerUri !== '') {
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['vite_asset_collector']['devServerUri']
        = $viteDevServerUri;
}

// Force EXT:news manual sorting on. Without it, tx_news_domain_model_news has
// no TCA `sortby`, so the Records module (and the EXT:records_list_types grid
// view) cannot drag-and-drop reorder news. This lives here — in version control —
// because config/system/settings.php is git-ignored, so the setting would
// otherwise be lost whenever that instance config is regenerated.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['news']['manualSorting'] = '1';

// Hide EXT:news' Web > News Administration backend module. Editors use the
// regular TYPO3 record/page modules and News API Studio instead. This also
// keeps /typo3/module/web/NewsAdministration/ from being registered.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['news']['showAdministrationModule'] = '0';

// Serve processed images as WebP. Measured on this install: a 640×800 portrait
// is 114 KB as the default quality-85 JPEG and 77 KB as WebP — and images are
// 95% of a chapter page's weight (1,287 KB of 1,354 KB), so nothing else on the
// page is worth optimising until this is.
//
// SVG stays SVG; it is not a raster format and converting it would rasterise
// icons. Everything else, including PNG, goes to WebP — alpha survives, so the
// signature artwork and the logo marks keep their transparency.
//
// Core's own default configuration recommends exactly this ("Ideally, use
// webp/avif here (future default?)"). It lives here rather than in
// config/system/settings.php because that file is git-ignored.
$GLOBALS['TYPO3_CONF_VARS']['GFX']['imageFileConversionFormats'] = [
    'svg' => 'svg',
    'default' => 'webp',
];

// StaticFileCache: let Apache serve the static files, never the PHP fallback.
//
// The fallback middleware is a convenience for setups whose webserver has no
// rewrite rules. It guards less than the rules do: it strips the query string
// before looking up the cached path, and it has no check for ADMCMD_prev — so a
// workspace preview link is answered with the live cached page instead of the
// workspace version. Measured here: 0.047s (from cache) instead of a render.
//
// public/.htaccess carries the full rule set, including the ADMCMD_prev and
// logged-in-cookie guards, and it is verified to serve a cache hit in ~0.011s
// without booting PHP. With one correct path there is no reason to keep a
// second, weaker one.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['staticfilecache']['useFallbackMiddleware'] = '0';

// Labels the Desiderio templates show on the lab sites that the extensions
// do not translate: keys only Desiderio's templates use
// ("No comments yet", "Share this article" …), and — for Chinese and
// Hungarian, which have no language packs here — the standard keys as well.
// German keeps the official language pack for every standard key.
// The WorkOS templates address their labels by domain (workos_auth.messages),
// so the override is registered under the file and the domain name.
foreach (['de' => ['blog', 'news', 'femanager'], 'zh' => ['blog', 'news', 'powermail', 'workos_auth', 'friendlycaptcha_official', 'form', 'felogin', 'femanager'], 'hu' => ['blog', 'news', 'powermail', 'workos_auth', 'friendlycaptcha_official', 'form', 'felogin', 'femanager']] as $siteLabelLanguage => $siteLabelExtensions) {
    foreach ($siteLabelExtensions as $siteLabelExtension) {
        $siteLabelOverride = 'EXT:site_package/Resources/Private/Language/Overrides/' . $siteLabelLanguage . '.' . $siteLabelExtension . '.xlf';
        $GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides'][$siteLabelLanguage]['EXT:' . $siteLabelExtension . '/Resources/Private/Language/locallang.xlf'][] = $siteLabelOverride;
        $GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides'][$siteLabelLanguage][$siteLabelExtension . '.messages'][] = $siteLabelOverride;
    }
}
unset($siteLabelLanguage, $siteLabelExtensions, $siteLabelExtension, $siteLabelOverride);

// English source labels for the additional gender choices in the lab.
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['default']['EXT:femanager/Resources/Private/Language/locallang.xlf'][]
    = 'EXT:site_package/Resources/Private/Language/Overrides/femanager.xlf';

// Backend login and site name per environment, the same way on DDEV and on
// Coolify: both load this file, while config/system/additional.php is
// git-ignored and generated by DDEV. LoginEnvironment maps the application
// context to DDEV, Staging or Live (anything else is named as it is); the
// login layout Resources/Private/TemplateOverrides/typo3/cms-backend/Layouts/
// Login.fluid.html shows the same data as badge and footnote, translated.
// loginHighlightColor colours the Core login button on views that keep the
// Core markup (the MFA step), loginFootnote is Core's footnote setting.
$loginEnvironment = \Webconsulting\SitePackage\Backend\LoginEnvironment::current();
$GLOBALS['TYPO3_CONF_VARS']['SYS']['sitename'] = $loginEnvironment->siteName();
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['backend'] = array_replace(
    is_array($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['backend'] ?? null) ? $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['backend'] : [],
    [
        'loginHighlightColor' => '#1b7a95',
        'loginFootnote' => $loginEnvironment->footnote(),
    ]
);
unset($loginEnvironment);

// German labels of the Core login and password-reset pages. The lab installs no
// TYPO3 language packs, so a German browser would otherwise see the German lab
// and WorkOS labels next to English Core labels.
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de']['EXT:backend/Resources/Private/Language/locallang.xlf'][]
    = 'EXT:site_package/Resources/Private/Language/Overrides/de.backend.xlf';
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de']['EXT:backend/Resources/Private/Language/locallang_reset_password.xlf'][]
    = 'EXT:site_package/Resources/Private/Language/Overrides/de.backend_reset_password.xlf';
// The SEO title field: the AI chat's approval card names it by this label.
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de']['EXT:seo/Resources/Private/Language/db.xlf'][]
    = 'EXT:site_package/Resources/Private/Language/Overrides/de.seo_db.xlf';

// German labels of the Lufox AI stack (chat, dashboard widgets, nr-llm)
// in the "Sie" form: the shipped ones say "du". The list and the reasons are
// in Translation\FormalGermanLabels.
foreach (\Webconsulting\SitePackage\Translation\FormalGermanLabels::registrations() as $formalLabelKey => $formalLabelFiles) {
    foreach ($formalLabelFiles as $formalLabelFile) {
        $GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de'][$formalLabelKey][] = $formalLabelFile;
    }
}
unset($formalLabelKey, $formalLabelFiles, $formalLabelFile);

// Lufox AI Chat (EXT:nr_mcp_agent): every chat turn goes to a waiting
// `ai-chat:worker`. The extension's default, "exec", starts a PHP process per
// turn from the web request and takes the binary from PHP_BINARY, which is an
// empty string under Apache's mod_php in the production image, so no turn
// would ever run there. The workers run in both environments: the container
// entrypoint keeps them alive in production (docker/coolify/ai-chat-worker.sh),
// a DDEV post-start hook starts the same loop locally. Without a free worker
// the extension still starts a process per turn, which works under DDEV's
// php-fpm. The task the chat runs on (llmTaskUid) differs per database and is
// written by sitepackage:seed-ai-stack; see docs/ai-chat.md.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['nr_mcp_agent']['processingStrategy'] = 'worker';

// The same chat in the shadcn/ui look of Desiderio's default preset, by CSS
// only: one backend stylesheet that sets the chat's --nr-chat-* colour
// properties on its two host elements. TYPO3 loads every registered backend
// stylesheet into each backend document, so it reaches the module iframe
// (<nr-chat-app>) and the top frame with the toolbar panel (<ai-chat-panel>).
// No template override, no JavaScript, nothing changed in the extension; the
// file explains what CSS can and cannot reach through the shadow DOM.
$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['site_package_nr_chat_shadcn']
    = 'EXT:site_package/Resources/Public/Css/Backend/nr-chat-shadcn.css';

// Cowriter (EXT:t3_cowriter) in the rich text editors the lab uses: the
// Desiderio preset (every Desiderio content block field) and TYPO3's default
// preset. Both files import the original preset unchanged and append the
// Cowriter module and buttons; the Visual Editor resolves the same preset names.
$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['desiderio'] = 'EXT:site_package/Configuration/RTE/Desiderio.yaml';
$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['default'] = 'EXT:site_package/Configuration/RTE/Default.yaml';

// A reseed writes no sys_history (decision 2a of 2026-12-05, docs/plans/
// 2026-12-04-installation-overhaul-concept.md section 14). `ddev lab-update`
// runs its seeders with SITEPACKAGE_RESEED_WITHOUT_HISTORY=1; only then, and
// only on the command line, DataHandler gets a history store that writes
// nothing. Without the variable, and in every web request, history is written
// as always. When it is on, the run says so on stderr. See
// Classes/DatabaseCleanup/ReseedHistorySwitch.php.
\Webconsulting\SitePackage\DatabaseCleanup\ReseedHistorySwitch::applyFromEnvironment($GLOBALS['TYPO3_CONF_VARS']);

$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['desiderio']['libraryHostExtensions'][] = 'site_package';
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = \Webconsulting\SitePackage\Social\XPostHook::class;

$GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['enhancers']['PublicSiteProfile']
    = \Webconsulting\SitePackage\PublicSites\ProfileEnhancer::class;

foreach (['processDatamapClass', 'processCmdmapClass'] as $hook) {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php'][$hook]['site_package_research']
        = \Webconsulting\SitePackage\Research\RecordMonitor::class;
}

\TYPO3\CMS\Extbase\Utility\ExtensionUtility::configurePlugin(
    'SitePackage',
    'ResearchSelection',
    [\Webconsulting\SitePackage\Controller\ResearchSelectionController::class => 'list'],
);
