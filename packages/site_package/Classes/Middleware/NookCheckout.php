<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Frontend\Cache\CacheInstruction;
use Webconsulting\SitePackage\Features\Shop\DemoDocuments;
use Webconsulting\SitePackage\Features\Shop\DemoOrderMail;
use Webconsulting\SitePackage\Features\Shop\DemoOrders;
use Webconsulting\SitePackage\Features\Shop\Nook;

final readonly class NookCheckout implements MiddlewareInterface
{
    public function __construct(private DemoOrders $orders, private DemoDocuments $documents, private DemoOrderMail $mail) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = $request->getAttribute('routing');
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        if (!$route instanceof PageArguments || !in_array($route->getPageId(), [Nook::CART, Nook::CHECKOUT], true)
            || !$site instanceof Site || $site->getIdentifier() !== 'desiderio' || !$language instanceof SiteLanguage) {
            return $handler->handle($request);
        }

        $owner = $request->getCookieParams()[DemoOrders::COOKIE] ?? '';
        $new = !is_string($owner) || !preg_match('/^[a-f0-9]{64}$/D', $owner);
        if ($new) {
            $owner = bin2hex(random_bytes(32));
        }
        $post = (array)$request->getParsedBody();
        if ($request->getMethod() === 'POST' && $route->getPageId() === Nook::CART && isset($post['nook'])) {
            $response = $this->submit($request, $site, $language, $owner, $post);
        } else {
            $cache = $request->getAttribute('frontend.cache.instruction') ?? new CacheInstruction();
            $cache->disableCache('Private demo order history');
            $response = $handler->handle($request->withAttribute('frontend.cache.instruction', $cache)->withCookieParams([DemoOrders::COOKIE => $owner] + $request->getCookieParams()));
        }
        // A late pickup must still leave the full example withdrawal period available.
        if ($new || ($response->getStatusCode() === 303 && in_array($post['nook'] ?? '', ['place', 'cash'], true))) {
            $response = $response->withAddedHeader('Set-Cookie', (string)Cookie::create(DemoOrders::COOKIE, $owner, time() + 30 * 86400, '/', null, true, true, false, Cookie::SAMESITE_LAX));
        }
        return $response->withHeader('Cache-Control', 'private, no-store')->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    /** @param array<string, mixed> $post */
    private function submit(ServerRequestInterface $request, Site $site, SiteLanguage $language, string $owner, array $post): ResponseInterface
    {
        $action = is_string($post['nook']) ? $post['nook'] : '';
        $token = is_string($post['token'] ?? null) ? $post['token'] : '';
        $uid = (int)($post['order'] ?? 0);
        $url = (string)$site->getRouter()->generateUri(Nook::CART, ['_language' => $language]);
        if ($action === 'place') {
            $uid = $this->orders->place($site, $language, $owner, $token);
            return new RedirectResponse($url . ($uid ? '#demo-' . $uid : '#nook-changed'), 303);
        }
        if ($uid < 1 || !hash_equals($this->orders->token($owner, $action, $uid), $token)) {
            return new Response('php://temp', 403);
        }
        if (in_array($action, DemoDocuments::TYPES, true)) {
            $order = $this->orders->history($owner, $uid, $language->getLocale()->getLanguageCode())[0] ?? null;
            if ($order && $this->documents->available($order, $action)) {
                $channel = $post['channel'] ?? 'pdf';
                if ($action !== 'contract' && in_array($channel, ['preview', 'eml'], true)) {
                    return $this->mail->render($order, $request, $action, $url . '#demo-' . $uid, $channel === 'eml');
                }
                return $this->documents->download($order, $request, $action);
            }
            return new Response('php://temp', 404);
        }
        $this->orders->change($owner, $uid, $action);
        return new RedirectResponse($url . '#demo-' . $uid, 303);
    }
}
