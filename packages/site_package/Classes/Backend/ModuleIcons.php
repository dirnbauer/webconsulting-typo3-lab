<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Backend;

use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

#[AsEventListener]
final readonly class ModuleIcons
{
    private const array ICONS = [
        'jobapplications_backend' => 'module-site-applications',
        'web_staticfilecache' => 'module-site-staticfilecache',
        'webcon_newsletter' => 'module-site-newsletter',
    ];

    private const array BLOG_ICONS = [
        'blog_BlogBlog' => 'module-site-blog',
        'blog_BlogBlogPosts' => 'module-site-blog-posts',
        'blog_BlogBlogComments' => 'module-site-blog-comments',
        'blog_BlogBlogSetup' => 'module-site-blog-setup',
    ];

    public function __construct(private ExtensionConfiguration $extensionConfiguration) {}

    public function __invoke(BeforeModuleCreationEvent $event): void
    {
        $module = $event->getIdentifier();
        $identifier = self::ICONS[$module] ?? null;
        if (isset(self::BLOG_ICONS[$module]) && $this->extensionConfiguration->get('site_package', 'useBlogModuleIcons')) {
            $identifier = self::BLOG_ICONS[$module];
        }
        if ($identifier === null) {
            return;
        }

        $configuration = $event->getConfiguration();
        // ModuleFactory resolves legacy icon paths after this event, overriding iconIdentifier.
        unset($configuration['icon']);
        $configuration['iconIdentifier'] = $identifier;
        $event->setConfiguration($configuration);
    }
}
