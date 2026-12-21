<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use Webconsulting\WebconNewsletter\Domain\Dto\Candidate;
use Webconsulting\WebconNewsletter\Domain\Dto\SourceSelection;
use Webconsulting\WebconNewsletter\Domain\Enum\SourceMode;
use Webconsulting\WebconNewsletter\Domain\Enum\TextSource;

/**
 * The issue "Lab letter, January 2027": six pages and two news of the lab, as
 * an editor would collect them in step 2 of the wizard.
 */
final class SampleIssue
{
    public const string SITE = 'desiderio';
    public const string TITLE = 'Lab letter, January 2027';
    public const string DATE = '2027-01-07';

    /** @var list<string> slugs, in the order of the mail */
    public const array PAGES = [
        '/desiderio/extensions/events',
        '/desiderio/extensions/glossary',
        '/desiderio/extensions/addresses',
        '/desiderio/extensions/members',
        '/desiderio/extensions/downloads',
        '/desiderio/extensions/jobs',
    ];

    /** @var list<string> path segments */
    public const array NEWS = [
        'desiderio-2-6-adds-theme-presets-per-page',
        'inline-editing-for-every-element',
    ];

    /**
     * @param list<int> $pages
     * @param list<int> $news
     * @return list<SourceSelection>
     */
    public static function sources(array $pages, array $news): array
    {
        return [
            new SourceSelection('pages', SourceMode::Fixed, $pages),
            new SourceSelection('news', SourceMode::Fixed, $news),
        ];
    }

    /**
     * @param list<SourceSelection> $sources
     * @return array<string, mixed>
     */
    public static function issue(int $folder, array $sources, int $user): array
    {
        return [
            'pid' => $folder,
            'site_identifier' => self::SITE,
            'title' => self::TITLE,
            'sys_language_uid' => 0,
            'issue_date' => self::DATE,
            'subject' => 'Lab letter, January 2027: six new features to try',
            'preheader' => 'Events, jobs, downloads and more, each with sample data.',
            'intro' => '<p>Six extensions for TYPO3 have moved into the lab. Each one has a page of its own, with sample data you can click through.</p>',
            'sources' => array_map(static fn(SourceSelection $source): array => $source->toArray(), $sources),
            'list_ids' => [1],
            'segment_ids' => [],
            'exclusion_list_ids' => [],
            'sender_id' => 1,
            'reply_to' => 'newsletter@example.org',
            // Step 4 asks an editor to confirm it. The lists of the dry run hold no contacts,
            // and with it the preview and the checks of the sample open at once.
            'consent_confirmed_by' => $user,
            'consent_confirmed_at' => time(),
            'state' => 'draft',
            'cruser_id' => $user,
            'edited_by' => $user,
            'edited_at' => time(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(int $folder, int|string $issue, int $position, Candidate $candidate): array
    {
        return [
            'pid' => $folder,
            'issue' => $issue,
            'sorting' => $position * 10,
            'source' => $candidate->source,
            'record_table' => $candidate->table,
            'record_uid' => $candidate->uid,
            'origin' => $candidate->origin,
            'title' => mb_substr($candidate->title, 0, 120),
            'text' => $candidate->text,
            'text_source' => $candidate->text === '' ? TextSource::None->value : $candidate->textSource->value,
            'show_image' => $candidate->imageFileUid > 0 ? 1 : 0,
            'image_file' => $candidate->imageFileUid,
            'url' => $candidate->url,
            'record_date' => $candidate->date?->getTimestamp() ?? 0,
            'excluded' => 0,
        ];
    }
}
