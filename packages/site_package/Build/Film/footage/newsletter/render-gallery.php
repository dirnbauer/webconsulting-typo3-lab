<?php

declare(strict_types=1);

// Render a short, illustrated edition with the same Fluid components as step 5.
// This is an in-memory screenshot fixture. It never writes issues or sends mail.
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use Webconsulting\SitePackage\Features\Newsletter\SampleIssue;
use Webconsulting\WebconNewsletter\Configuration\DesignData;
use Webconsulting\WebconNewsletter\Configuration\UtmData;
use Webconsulting\WebconNewsletter\Domain\Dto\EmailDocument;
use Webconsulting\WebconNewsletter\Domain\Dto\EmailItem;
use Webconsulting\WebconNewsletter\Domain\Dto\FooterData;
use Webconsulting\WebconNewsletter\Domain\Model\Issue;
use Webconsulting\WebconNewsletter\Email\EmailImage;
use Webconsulting\WebconNewsletter\Email\EmailLabels;
use Webconsulting\WebconNewsletter\Email\EmailRenderer;
use Webconsulting\WebconNewsletter\Email\ImageResolver;
use Webconsulting\WebconNewsletter\Email\LinkDecorator;
use Webconsulting\WebconNewsletter\Email\PlainTextRenderer;
use Webconsulting\WebconNewsletter\Email\TokenRepository;

$loader = require dirname(__DIR__, 6) . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(1, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
$container = Bootstrap::init($loader);
$site = $container->get(SiteFinder::class)->getSiteByIdentifier(SampleIssue::SITE);
$tokens = new TokenRepository();
$images = new class () extends ImageResolver {
    public function __construct() {}

    public function item(int $fileUid, Site $site, string $fallbackAlt): EmailImage
    {
        return new EmailImage("https://gallery.invalid/$fileUid.webp", 550, 108, $fallbackAlt);
    }

    public function logo(string $identifier, Site $site, string $alt): ?EmailImage
    {
        return null;
    }
};
$renderer = new EmailRenderer(
    $tokens,
    $images,
    new EmailLabels($container->get(LanguageServiceFactory::class)),
    new LinkDecorator(),
    new PlainTextRenderer(),
    $container->get(EventDispatcherInterface::class),
);
$copy = [
    'en' => [SampleIssue::TITLE, 'Help readers sign up for workshops and look up terms.',
        'Events: list, calendar and registration', 'Publish workshops, take registrations and keep a waiting list.',
        'Glossary: explain terms as people read', 'Give each term a page and show a short definition in the text.'],
    'de' => ['Lab Letter, Jänner 2027', 'Diesmal geht es um Workshops und ein Glossar.',
        'Veranstaltungen: Kalender und Anmeldung', 'Kurse ankündigen und Anmeldungen verwalten.',
        'Glossar: Begriffe direkt im Text erklären', 'Kurze Definitionen erscheinen direkt beim Lesen.'],
    'zh' => ['实验室月报，2027 年 1 月', '两项功能，帮助访客在网站上找到所需信息。',
        '活动：列表、日历与报名', '发布工作坊信息，接受报名并管理候补名单。',
        '术语表：阅读时查看释义', '为每个术语创建独立页面，并在正文中显示简短的解释。'],
    'hu' => ['Lab Letter, 2027. január', 'Ebben a számban a műhelyekről és a fogalomtárról olvashat.',
        'Rendezvények: naptár és jelentkezés', 'Hirdessen tanfolyamokat és kezelje a jelentkezéseket.',
        'Fogalomtár: magyarázat olvasás közben', 'A rövid magyarázat közvetlenül a szövegben jelenik meg.'],
];
foreach ($site->getLanguages() as $language) {
    $code = $language->getLocale()->getLanguageCode();
    [$title, $intro, $events, $registration, $glossary, $definition] = $copy[$code];
    $items = [
        new EmailItem($events, $registration, 'https://gallery.invalid/events', 'pages', 1),
        new EmailItem($glossary, $definition, 'https://gallery.invalid/glossary', 'pages', 2),
    ];
    foreach ($tokens->presets() as $preset) {
        $document = new EmailDocument(
            issue: Issue::fromRow(['title' => $title, 'site_identifier' => SampleIssue::SITE, 'sys_language_uid' => $language->getLanguageId()]),
            site: $site, language: $language, title: $title, date: new DateTimeImmutable(SampleIssue::DATE),
            subject: $title, preheader: '', introHtml: '<p>' . $intro . '</p>', closing: '', items: $items,
            footer: new FooterData(), preset: $preset, design: new DesignData($preset), utm: new UtmData(false),
            siteName: 'Desiderio',
        );
        echo json_encode([$code, $preset, $renderer->render($document)->html], JSON_THROW_ON_ERROR) . "\n";
    }
}
