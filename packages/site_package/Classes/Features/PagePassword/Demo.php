<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\PagePassword;

/** The site configuration points to UNLOCK. Only the invitation belongs in the menu. */
final class Demo
{
    public const int INTRO = 12290;
    public const int UNLOCK = 12291;
    public const int SECRET = 12292;
    public const string PARENT = '/desiderio/extensions';
    public const string OVERVIEW = self::PARENT . '/page-password';
    public const string SLUG = self::OVERVIEW . '/preview';
    public const string PASSWORD = 'Studio-27';
    public const string MARKER = 'sitepackage:page-password';

    /** @return array<int, array<string, int|string>> */
    public static function pages(int $parent): array
    {
        $private = [
            'pid' => self::INTRO,
            'nav_hide' => 1,
            'no_search' => 1,
            'no_search_sub_entries' => 1,
            'no_index' => 1,
            'no_follow' => 1,
            'tx_staticfilecache_cache' => 0,
            'tx_staticfilecache_cache_force' => 0,
            'tx_staticfilecache_cache_offline' => 0,
        ];

        return [
            self::INTRO => [
                'pid' => $parent,
                'slug' => self::SLUG,
                'title' => 'Studio invitation',
                'abstract' => 'Try a shared password to open a private design preview without a member account.',
                'description' => 'See how Page Password protects a hidden TYPO3 page. Use the demo password to open the studio notes.',
                'nav_hide' => 0,
            ],
            self::UNLOCK => [
                'slug' => self::OVERVIEW . '/unlock',
                'title' => 'Password required',
            ] + $private,
            self::SECRET => [
                'slug' => self::OVERVIEW . '/secret',
                'title' => 'Studio notes',
                'tx_pagepassword_enable' => 1,
                'tx_pagepassword_extend_to_subpages' => 0,
            ] + $private,
        ];
    }

    /** @return array<string, array<string, int|string>> */
    public static function content(): array
    {
        return [
            'intro' => [
                'pid' => self::INTRO,
                'CType' => 'desiderio_headerpage',
                'eyebrow' => 'Page Password',
                'header' => 'A private studio preview',
                'subheadline' => 'Can a chair, a reading light and a side table fit in a narrow alcove? Use the demo password to open the designer’s floor plan.',
                'button_text' => 'Open the studio notes',
                'button_link' => 't3://page?uid=' . self::SECRET,
            ],
            'guide' => [
                'pid' => self::INTRO,
                'CType' => 'desiderio_contenthighlight',
                'variant' => 'muted',
                'alignment' => 'center',
                'header' => 'Try a second visit',
                // DataHandler separates RTE paragraphs with CRLF.
                'content' => '<p>Once you enter <strong>' . self::PASSWORD . '</strong>, TYPO3 remembers access for this browser session. Visit the studio notes again to go straight to the plan.</p>' . "\r\n"
                    . '<p>Now open the same link in a private window. Page Password asks you to unlock the page again, even when you know its address.</p>',
            ],
            'form' => [
                'pid' => self::UNLOCK,
                'CType' => 'pagepassword_form',
                'header' => '',
            ],
            'notes' => [
                'pid' => self::SECRET,
                'CType' => 'desiderio_headerpage',
                'eyebrow' => 'Studio notes · 01',
                'header' => 'A reading nook in 90 cm',
                'subheadline' => 'In a narrow alcove, the floor lamp and side table compete for the same patch of floor. Put the light on the wall and let one arm of the chair double as a shelf.',
                'button_text' => 'Back to Page Password',
                'button_link' => 't3://page?uid=' . self::INTRO,
            ],
        ];
    }
}
