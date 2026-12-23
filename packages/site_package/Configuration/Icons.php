<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
    'module-site-blog' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-blog.svg',
    ],
    'module-site-blog-posts' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-blog-posts.svg',
    ],
    'module-site-blog-comments' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-blog-comments.svg',
    ],
    'module-site-blog-setup' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-blog-setup.svg',
    ],
    'module-site-newsletter' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-newsletter.svg',
    ],
    'module-site-applications' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-applications.svg',
    ],
    'module-site-staticfilecache' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/module-staticfilecache.svg',
    ],
    // Custom v14 line-art icon used to override the third-party tt_address
    // "Addresses" content element icon (see TCA/Overrides/tt_content.php),
    // so it matches the rest of the New Content Element Wizard. Avoids editing
    // vendor/friendsoftypo3/tt-address (which a composer update would overwrite).
    'site-ce-address' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:site_package/Resources/Public/Icons/ce-address.svg',
    ],
];
