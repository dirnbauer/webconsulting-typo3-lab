<?php
declare(strict_types=1);
// Run inside the disposable TYPO3 14.3 fixture after its normal bootstrap/seed.
$root = $argv[1] ?? getcwd();
$loader = require $root . '/vendor/autoload.php';
\TYPO3\CMS\Core\Core\SystemEnvironmentBuilder::run(1, \TYPO3\CMS\Core\Core\SystemEnvironmentBuilder::REQUESTTYPE_CLI);
\TYPO3\CMS\Core\Core\Bootstrap::init($loader);

final readonly class CapturedSiteRequests extends \TYPO3\CMS\Core\Http\RequestFactory
{
    public \stdClass $capture;
    public function __construct() { $this->capture = (object)['requests' => []]; }
    public function request(string $uri, string $method = 'GET', array $options = [], ?string $context = null): \Psr\Http\Message\ResponseInterface
    {
        $this->capture->requests[] = [$uri, $options];
        if ($method === 'GET') return new \GuzzleHttp\Psr7\Response(404);
        $input = json_decode($options['body'], true);
        $parts = parse_url($uri);
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        return new \TYPO3\CMS\Core\Http\JsonResponse([
            'target' => $input['target'], 'pageId' => $input['pageId'], 'language' => $input['language'],
            'status' => 'resolved', 'url' => $origin . '/detail-a', 'detailPageId' => 102,
        ]);
    }
}

use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\T3opsLinkchecker\Access;
use Webconsulting\T3opsLinkchecker\RecordResolver;
use Webconsulting\T3opsLinkchecker\RequestAuth;

$original = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Site\SiteFinder::class)->getSiteByIdentifier('fixture');
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker']['selfAuthUsername'] = 'fixture-user';
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker']['selfAuthPassword'] = 'fixture-password';
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker']['backendUrl'] = (string)$original->getBase() . 'typo3/';
foreach ([true, false] as $ownOrigin) {
    $site = $ownOrigin ? $original : new \TYPO3\CMS\Core\Site\Entity\Site('other-origin', 101, array_replace($original->getConfiguration(), ['base' => 'https://other.example.test/']));
    $http = new CapturedSiteRequests();
    $resolver = new RecordResolver($http, new RequestAuth(new Access(), new \Webconsulting\T3opsLinkchecker\Store(GeneralUtility::makeInstance(\TYPO3\CMS\Core\Database\ConnectionPool::class))), new Access());
    $result = $resolver->check($site, 101, 'tt_content', ['uid' => 201, 'pid' => 101, 'sys_language_uid' => 0], 'bodytext', 't3://record?identifier=fixture_a&uid=101');
    if (count($http->capture->requests) !== 2 || ($result['detailPageId'] ?? null) !== 102) throw new RuntimeException('The resolver did not exercise both requests.');
    foreach ($http->capture->requests as [$uri, $options]) {
        if ($options['allow_redirects'] !== false || isset($options['auth']) !== $ownOrigin) throw new RuntimeException('HTTP credentials escaped their registered origin or followed a redirect.');
    }
}
echo "Record self-authentication stays on the registered origin; redirects remain disabled.\n";
