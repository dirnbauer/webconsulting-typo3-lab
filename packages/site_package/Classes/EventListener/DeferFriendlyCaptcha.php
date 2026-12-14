<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Page\Event\BeforeJavaScriptsRenderingEvent;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;

/**
 * Even with start mode "focus", loading the SDK immediately requests
 * remote frames. Wait for use of a protected form before loading it.
 */
#[AsEventListener('site-package/defer-friendly-captcha')]
final readonly class DeferFriendlyCaptcha
{
    public function __construct(
        private SystemResourceFactory $resources,
        private SystemResourcePublisherInterface $publisher,
    ) {}

    public function __invoke(BeforeJavaScriptsRenderingEvent $event): void
    {
        if ($event->isInline()) {
            return;
        }
        $assets = $event->getAssetCollector();
        $sdk = $assets->getJavaScripts($event->isPriority())['friendlycaptcha'] ?? null;
        $source = $sdk['source'] ?? '';
        if (is_string($source) && str_starts_with($source, 'EXT:friendlycaptcha_official/Resources/Public/JavaScript/lib/')) {
            $uri = $this->publisher->generateUri($this->resources->createPublicResource($source), null);
        } elseif (is_string($source) && preg_match('~^/_assets/vite/friendlycaptcha/\d+\.\d+\.\d+/site\.compat\.min\.js$~D', $source)) {
            $uri = $source;
        } else {
            return;
        }
        $assets->removeJavaScript('friendlycaptcha')->addJavaScript(
            'friendlycaptcha',
            'EXT:site_package/Resources/Public/JavaScript/captcha-on-demand.js',
            ['defer' => true, 'data-sdk' => (string)$uri],
            ['priority' => $event->isPriority(), 'csp' => true],
        );
    }
}
