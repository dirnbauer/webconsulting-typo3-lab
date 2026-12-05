<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use PHPUnit\Framework\Attributes\Group;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ReferenceIndex;

/**
 * A rehearsal of the cleanup on a large synthetic database with the shapes
 * production has and the local lab lacks: three sites, years of editors'
 * sys_history and sys_log, five workspaces with open changes (two deleted,
 * one missing), tens of thousands of deleted records, news, tt_address,
 * Powermail forms with mails and answers that name deleted fields, blog
 * comments and tags, redirects, a Solr index queue and a large reference
 * index. No production data: every row is generated here.
 *
 * The run: a dry run (timed), then --execute step by step (time and peak
 * memory per step), then checks in plain SQL that do not use the planner,
 * and a second dry run. The numbers go to STDERR and to
 * <var>/rehearsal.json of the test instance.
 *
 * Run: Build/Scripts/runTests.sh -s functionalRehearsal (REHEARSAL_SCALE=2
 * doubles every count).
 */
#[Group('rehearsal')]
final class RehearsalTest extends CleanupTestCase
{
    protected array $coreExtensionsToLoad = [
        'extbase', 'fluid', 'frontend', 'workspaces', 'redirects', 'lowlevel', 'scheduler', 'seo', 'form', 'reports',
        'dashboard', 'backend', 'tstemplate', 'install', 'filelist', 'info',
    ];

    protected array $testExtensionsToLoad = [
        'in2code/powermail',
        'georgringer/news',
        'friendsoftypo3/tt-address',
        't3g/blog',
        'apache-solr-for-typo3/solr',
        __DIR__ . '/../Fixtures/Extensions/cleanup_fixture',
    ];

    private const STEPS = ['deleted', 'orphans', 'workspaces', 'transient', 'diffsource', 'rebuild'];

    private int $scale = 1;

    /** @var array<string, array<string, true>> table => existing columns */
    private array $columns = [];

    /** @var array<string, list<array<string, int|string|null>>> */
    private array $buffer = [];

    /** @var array<string, mixed> */
    private array $metrics = [];

    private int $now = 0;

    public function testRehearsal(): void
    {
        $this->scale = max(1, (int)(getenv('REHEARSAL_SCALE') ?: 1));
        $this->now = time();
        mt_srand(20261205);

        $this->timed('generate', fn() => $this->generate());
        // The core builds the index at about 20 elements a second here (workspaces loaded, every relation
        // resolved): an hour for this database. The index is therefore written by SQL from the same
        // relations, and the core's rate is measured on a sample to extrapolate a full rebuild.
        $this->timed('reference index by SQL (before the run)', fn() => $this->referenceIndexBySql());
        $this->timed('core index update, sample of 500 elements', function (): void {
            $index = $this->get(ReferenceIndex::class);
            foreach (array_map('intval', $this->connection()->executeQuery('SELECT uid FROM tt_content WHERE deleted = 0 AND t3ver_wsid = 0 ORDER BY uid LIMIT 500')->fetchFirstColumn()) as $uid) {
                $index->updateRefIndexTable('tt_content', $uid);
            }
        });
        $this->metrics['reference index rows before'] = $this->countRows('sys_refindex');
        $before = $this->sizes();
        $this->metrics['database before'] = $this->total($before);
        $snapshot = $this->liveSnapshot();
        $protectedChecksums = $this->checksums(['sys_history', 'sys_log', 'sys_template']);
        $solrQueue = $this->countRows('tx_solr_indexqueue_item');
        foreach (['answers whose field is missing' => $this->answersWithoutField(), 'mails whose form is missing' => $this->mailsWithoutForm()] as $label => $count) {
            self::assertSame(0, $count, $label . ' before the run (the generator keeps them consistent)');
        }

        // Dry run of every step, schema included: nothing may change.
        $fingerprint = $this->databaseFingerprint();
        $dryReport = Environment::getVarPath() . '/rehearsal-dry-run.md';
        $dry = $this->timed('dry run (all steps, schema included)', fn() => $this->cleanup(['--step' => [...self::STEPS, 'schema'], '--report' => $dryReport]));
        self::assertSame(0, $dry['status'], $dry['output']);
        self::assertSame($fingerprint, $this->databaseFingerprint(), 'the dry run changed nothing');
        $planned = $this->plannedFromReport($dryReport);

        // --execute, step by step, as the runbook does it.
        $counts = $this->rowCounts();
        foreach (self::STEPS as $step) {
            $options = ['--execute' => true, '--step' => [$step], '--report' => Environment::getVarPath() . '/rehearsal-execute-' . $step . '.md'];
            if ($step === 'rebuild') {
                $options['--quick-refindex'] = true;
            }
            $result = $this->timed('execute ' . $step, fn() => $this->cleanup($options));
            self::assertSame(0, $result['status'], $step . ': ' . $result['output']);
        }
        $after = $this->sizes();
        $this->metrics['database after'] = $this->total($after);
        $removed = [];
        foreach ($this->rowCounts() as $table => $rows) {
            if (($counts[$table] ?? 0) > $rows) {
                $removed[$table] = ($counts[$table] ?? 0) - $rows;
            }
        }
        ksort($removed);
        $this->metrics['rows removed per table'] = $removed;
        $this->metrics['rows planned per table (dry run)'] = $planned;

        // Independent checks (plain SQL against the rows before and after).
        self::assertSame($protectedChecksums, $this->checksums(['sys_history', 'sys_log', 'sys_template']), 'sys_history, sys_log and sys_template are untouched (rows and CHECKSUM TABLE)');
        $this->metrics['solr index queue rows before / after'] = [$solrQueue, $this->countRows('tx_solr_indexqueue_item')];
        self::assertSame([], array_diff_key($removed, $planned, ['sys_refindex' => true, 'tx_solr_indexqueue_item' => true]), 'no table lost rows the dry run did not announce');
        self::assertSame([], $this->unexplainedLiveRemovals($snapshot), 'every live row that went had a reason: its page, parent, original or workspace went');
        self::assertSame(0, $this->answersWithoutField(), 'every answer still has its field (finding 1)');
        self::assertSame(0, $this->mailsWithoutForm(), 'every mail still has its form (finding 1)');
        self::assertSame([], $this->unjustifiedDeletedRows(), 'every row still flagged deleted is kept for a reason');
        self::assertSame([], $this->danglingMmRows(), 'no MM row points to a missing record');
        self::assertSame(0, $this->countRows('tt_content', 't3ver_wsid IN (2, 3, 6)') + $this->countRows('sys_workspace', 'deleted = 1'), 'versions of deleted and missing workspaces and the deleted workspaces are gone');
        self::assertSame(0, $this->staleOwnIndexRows(), 'no reference-index row of a missing or deleted record');
        self::assertSame(0, $this->countRows('be_sessions', 'ses_tstamp < ' . ($this->now - 28800)) + $this->countRows('sys_lockedrecords', 'tstamp < ' . ($this->now - 7200)));
        foreach ($planned as $table => $rows) {
            if ($table !== 'sys_refindex') {
                self::assertSame($rows, $removed[$table] ?? 0, $table . ': the dry run said what --execute removed');
            }
        }

        $again = $this->timed('second dry run', fn() => $this->cleanup());
        self::assertStringContainsString('Nothing left to do.', $again['output']);

        $this->metrics['per table'] = array_map(
            static fn(array $size, string $table): array => ['before' => $size, 'after' => $after[$table] ?? ['rows' => 0, 'bytes' => 0]],
            $before,
            array_keys($before),
        );
        $this->metrics['per table'] = array_combine(array_keys($before), $this->metrics['per table']);
        $json = (string)json_encode($this->metrics, JSON_PRETTY_PRINT);
        file_put_contents(Environment::getVarPath() . '/rehearsal.json', $json);
        fwrite(STDERR, "\nREHEARSAL " . $json . "\n");
    }

    // ------------------------------------------------------------ generator

    private function generate(): void
    {
        $rows = [];
        $s = $this->scale;
        // Editors and the command-line user.
        for ($uid = 10; $uid < 40; $uid++) {
            $this->add('be_users', ['uid' => $uid, 'pid' => 0, 'username' => 'editor' . $uid, 'password' => 'x', 'deleted' => $uid >= 37 ? 1 : 0]);
        }
        foreach ([1 => 'Staging', 2 => 'Old campaign', 3 => 'Abandoned', 4 => 'Review', 5 => 'Translation'] as $uid => $title) {
            $this->add('sys_workspace', ['uid' => $uid, 'pid' => 0, 'title' => $title, 'deleted' => in_array($uid, [2, 3], true) ? 1 : 0]);
        }
        $this->add('sys_file_storage', [
            'uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 0,
            'configuration' => '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
                . '<field index="basePath"><value index="vDEF">fileadmin/</value></field><field index="pathType"><value index="vDEF">relative</value></field>'
                . '<field index="caseSensitive"><value index="vDEF">1</value></field></language></sheet></data></T3FlexForms>',
        ]);
        for ($uid = 1; $uid <= 3000 * $s; $uid++) {
            $this->add('sys_file', ['uid' => $uid, 'pid' => 0, 'storage' => 1, 'identifier' => '/images/' . $uid . '.jpg', 'name' => $uid . '.jpg']);
        }
        for ($uid = 1; $uid <= 5000 * $s; $uid++) {
            $this->add('sys_file_processedfile', ['uid' => $uid, 'storage' => 1, 'original' => $uid % 10 === 0 ? 900000 + $uid : 1 + $uid % (3000 * $s), 'identifier' => '/_processed_/' . $uid . '.jpg', 'name' => $uid . '.jpg', 'task_type' => 'Image.CropScaleMask', 'configurationsha1' => sha1((string)$uid), 'originalfilesha1' => 'x', 'checksum' => 'x']);
        }

        // Page trees: 3 sites x 10 sections x 10 x 10 (x scale), a storage folder and a blog per site.
        $pageUid = 0;
        $contentUid = 0;
        $pages = [];
        foreach ([1, 2, 3] as $site) {
            $root = ++$pageUid;
            $this->add('pages', ['uid' => $root, 'pid' => 0, 'title' => 'Site ' . $site, 'is_siteroot' => 1, 'doktype' => 1]);
            $this->add('sys_template', ['uid' => $site, 'pid' => $root, 'title' => 'Site ' . $site, 'root' => 1, 'config' => 'page = PAGE']);
            for ($t = 0; $t < 3; $t++) {
                $this->add('sys_template', ['uid' => 10 * $site + $t, 'pid' => $root, 'title' => 'old template ' . $t, 'deleted' => 1]);
            }
            $folder = ++$pageUid;
            $this->add('pages', ['uid' => $folder, 'pid' => $root, 'title' => 'Storage', 'doktype' => 254]);
            $pages[$site] = ['root' => $root, 'folder' => $folder, 'content' => [], 'deleted' => []];
            for ($section = 0; $section < 10; $section++) {
                $sectionDeleted = $section === 9;
                $sectionUid = ++$pageUid;
                $this->add('pages', ['uid' => $sectionUid, 'pid' => $root, 'title' => 'Section ' . $section, 'doktype' => 1, 'deleted' => $sectionDeleted ? 1 : 0]);
                $this->add('pages', ['uid' => ++$pageUid, 'pid' => $root, 'title' => 'Sektion ' . $section, 'doktype' => 1, 'sys_language_uid' => 1, 'l10n_parent' => $sectionUid,
                    'deleted' => $sectionDeleted && $site !== 1 ? 1 : 0]);
                $pages[$site]['content'][] = [$sectionUid, $sectionDeleted];
                for ($sub = 0; $sub < 10 * $s; $sub++) {
                    $subUid = ++$pageUid;
                    $this->add('pages', ['uid' => $subUid, 'pid' => $sectionUid, 'title' => 'Sub ' . $sub, 'doktype' => 1, 'deleted' => $sectionDeleted ? 1 : 0]);
                    $pages[$site]['content'][] = [$subUid, $sectionDeleted];
                    for ($leaf = 0; $leaf < 10; $leaf++) {
                        $leafUid = ++$pageUid;
                        // Site 1, section 9: one page was restored from the recycler, its parents stay deleted.
                        $leafDeleted = $sectionDeleted ? !($site === 1 && $sub === 0 && $leaf === 0) : mt_rand(1, 100) <= 4;
                        $this->add('pages', ['uid' => $leafUid, 'pid' => $subUid, 'title' => 'Page ' . $leaf, 'doktype' => 1, 'deleted' => $leafDeleted ? 1 : 0]);
                        $pages[$site]['content'][] = [$leafUid, $leafDeleted];
                    }
                }
            }
            // Blog posts (doktype 137) in a folder, with tags and authors.
            $blog = ++$pageUid;
            $this->add('pages', ['uid' => $blog, 'pid' => $root, 'title' => 'Blog', 'doktype' => 254]);
            for ($post = 0; $post < 60 * $s; $post++) {
                $postUid = ++$pageUid;
                $postDeleted = mt_rand(1, 100) <= 10;
                $this->add('pages', ['uid' => $postUid, 'pid' => $blog, 'title' => 'Post ' . $post, 'doktype' => 137, 'deleted' => $postDeleted ? 1 : 0, 'tags' => 2, 'authors' => 1]);
                $pages[$site]['posts'][] = $postUid;
                $this->add('tx_blog_tag_pages_mm', ['uid_local' => $postUid, 'uid_foreign' => mt_rand(1, 100), 'sorting' => 1]);
                $this->add('tx_blog_tag_pages_mm', ['uid_local' => $postUid, 'uid_foreign' => mt_rand(1, 100), 'sorting' => 2]);
                $this->add('tx_blog_post_author_mm', ['uid_local' => $postUid, 'uid_foreign' => mt_rand(1, 20), 'sorting' => 1]);
                for ($c = 0; $c < 5; $c++) {
                    $this->add('tx_blog_domain_model_comment', ['pid' => $postUid, 'name' => 'Reader', 'comment' => str_repeat('Nice post. ', 10), 'deleted' => mt_rand(1, 100) <= 20 ? 1 : 0, 'parentid' => $postUid, 'parenttable' => 'pages']);
                }
            }
        }
        for ($tag = 1; $tag <= 100; $tag++) {
            $this->add('tx_blog_domain_model_tag', ['uid' => $tag, 'pid' => 4, 'title' => 'Tag ' . $tag, 'deleted' => $tag % 10 === 0 ? 1 : 0]);
        }
        for ($author = 1; $author <= 20; $author++) {
            $this->add('tx_blog_domain_model_author', ['uid' => $author, 'pid' => 4, 'name' => 'Author ' . $author, 'deleted' => $author === 20 ? 1 : 0]);
        }

        // Categories.
        for ($uid = 1; $uid <= 300; $uid++) {
            $this->add('sys_category', ['uid' => $uid, 'pid' => 0, 'title' => 'Category ' . $uid, 'deleted' => $uid % 10 === 0 ? 1 : 0]);
        }

        // Content: 12 elements per page. On deleted pages 70 % deleted; elsewhere 15 %.
        $liveDefault = [];
        $deletedDefault = [];
        foreach ($pages as $site) {
            foreach ($site['content'] as [$pid, $pageDeleted]) {
                for ($i = 0; $i < 12; $i++) {
                    $uid = ++$contentUid;
                    $deleted = $pageDeleted ? mt_rand(1, 100) <= 70 : mt_rand(1, 100) <= 15;
                    $this->add('tt_content', ['uid' => $uid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid, 'bodytext' => str_repeat('Lorem ipsum dolor sit amet. ', 8), 'deleted' => $deleted ? 1 : 0, 'image' => $uid % 3 === 0 ? 1 : 0, 'categories' => $uid % 4 === 0 ? 2 : 0, 'tx_cleanupfixture_items' => $uid % 20 === 0 ? 2 : 0]);
                    if ($deleted) {
                        $deletedDefault[] = [$uid, $pid];
                    } else {
                        $liveDefault[] = [$uid, $pid];
                    }
                    if ($uid % 3 === 0) {
                        $this->add('sys_file_reference', ['pid' => $pid, 'uid_local' => 1 + $uid % (3000 * $s), 'uid_foreign' => $uid, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
                    }
                    if ($uid % 4 === 0) {
                        $this->add('sys_category_record_mm', ['uid_local' => 1 + $uid % 300, 'uid_foreign' => $uid, 'tablenames' => 'tt_content', 'fieldname' => 'categories', 'sorting_foreign' => 1]);
                        $this->add('sys_category_record_mm', ['uid_local' => 1 + ($uid * 7) % 300, 'uid_foreign' => $uid, 'tablenames' => 'tt_content', 'fieldname' => 'categories', 'sorting_foreign' => 2]);
                    }
                    if ($uid % 20 === 0) {
                        $this->add('tx_cleanupfixture_item', ['pid' => $pid, 'title' => 'Item', 'foreign_table_parent_uid' => $uid]);
                        $this->add('tx_cleanupfixture_item', ['pid' => $pid, 'title' => 'Item', 'foreign_table_parent_uid' => $uid]);
                    }
                }
            }
        }
        // Translations: 30 % of the live elements, with a diff source; 5 % of the deleted ones keep a live translation.
        $diff = (string)json_encode(['header' => 'Original header', 'bodytext' => str_repeat('Original text at translation time. ', 40)]);
        foreach ($liveDefault as [$uid, $pid]) {
            if (mt_rand(1, 100) <= 30) {
                $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid . ' (de)', 'sys_language_uid' => 1, 'l18n_parent' => $uid, 'l18n_diffsource' => $diff]);
            }
        }
        foreach ($deletedDefault as [$uid, $pid]) {
            if (mt_rand(1, 100) <= 5) {
                $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid . ' (de)', 'sys_language_uid' => 1, 'l18n_parent' => $uid, 'l18n_diffsource' => $diff]);
            }
        }
        // Workspaces: versions of live elements in 1 (50 flagged deleted), 4 and 5 (live), 2 and 3 (deleted) and 6 (missing).
        $versions = [1 => 1000, 2 => 400, 3 => 100, 4 => 600, 5 => 300, 6 => 200];
        foreach ($versions as $workspace => $count) {
            for ($v = 0; $v < $count * $s; $v++) {
                [$liveUid, $pid] = $liveDefault[mt_rand(0, count($liveDefault) - 1)];
                $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Changed in ' . $workspace, 't3ver_wsid' => $workspace, 't3ver_oid' => $liveUid, 'deleted' => $workspace === 1 && $v < 50 ? 1 : 0]);
            }
        }
        for ($v = 0; $v < 100 * $s; $v++) {
            $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $liveDefault[$v][1], 'CType' => 'text', 'header' => 'New in 4', 't3ver_wsid' => 4, 't3ver_state' => 1]);
            $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $liveDefault[$v][1], 'CType' => 'text', 'header' => 'New in 2', 't3ver_wsid' => 2, 't3ver_state' => 1]);
            $this->add('tt_content', ['uid' => ++$contentUid, 'pid' => $liveDefault[$v + 200][1], 'CType' => 'text', 'header' => 'Delete placeholder', 't3ver_wsid' => 5, 't3ver_state' => 2, 't3ver_oid' => $liveDefault[$v + 200][0]]);
        }

        // News (with tags, categories, related news, media) and addresses in each site's storage folder.
        $newsUid = 0;
        for ($tag = 1; $tag <= 300; $tag++) {
            $this->add('tx_news_domain_model_tag', ['uid' => $tag, 'pid' => $pages[1]['folder'], 'title' => 'Tag ' . $tag, 'deleted' => $tag % 10 === 0 ? 1 : 0]);
        }
        foreach ($pages as $site) {
            for ($n = 0; $n < 2000 * $s; $n++) {
                $uid = ++$newsUid;
                $this->add('tx_news_domain_model_news', ['uid' => $uid, 'pid' => $site['folder'], 'title' => 'News ' . $uid, 'bodytext' => str_repeat('News text. ', 20), 'datetime' => $this->now - $uid * 3600, 'deleted' => mt_rand(1, 100) <= 25 ? 1 : 0, 'tags' => 2, 'categories' => 1, 'fal_media' => $uid % 2]);
                $this->add('tx_news_domain_model_news_tag_mm', ['uid_local' => $uid, 'uid_foreign' => 1 + $uid % 300, 'sorting' => 1]);
                $this->add('tx_news_domain_model_news_tag_mm', ['uid_local' => $uid, 'uid_foreign' => 1 + ($uid * 13) % 300, 'sorting' => 2]);
                $this->add('sys_category_record_mm', ['uid_local' => 1 + ($uid * 3) % 300, 'uid_foreign' => $uid, 'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'categories', 'sorting_foreign' => 1]);
                if ($uid % 10 === 0 && $uid > 1) {
                    $this->add('tx_news_domain_model_news_related_mm', ['uid_local' => $uid, 'uid_foreign' => $uid - 1, 'sorting' => 1]);
                }
                if ($uid % 2 === 1) {
                    $this->add('sys_file_reference', ['pid' => $site['folder'], 'uid_local' => 1 + $uid % (3000 * $s), 'uid_foreign' => $uid, 'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'fal_media']);
                }
            }
            for ($a = 0; $a < 1500 * $s; $a++) {
                $this->add('tt_address', ['pid' => $site['folder'], 'name' => 'Person ' . $a, 'email' => 'person' . $a . '@example.org', 'deleted' => mt_rand(1, 100) <= 20 ? 1 : 0]);
            }
        }

        // Powermail: 100 forms per site (25 % deleted, with their pages and fields), 8 fields each, 10 % of the
        // fields of live forms deleted; mails to all forms (also to deleted ones: the archive), 8 answers each.
        $formUid = $pageUidPm = $fieldUid = 0;
        $fieldsOfForm = [];
        foreach ($pages as $site) {
            for ($f = 0; $f < 100; $f++) {
                $form = ++$formUid;
                $formDeleted = mt_rand(1, 100) <= 25;
                $this->add('tx_powermail_domain_model_form', ['uid' => $form, 'pid' => $site['folder'], 'title' => 'Form ' . $form, 'deleted' => $formDeleted ? 1 : 0, 'pages' => 2]);
                for ($p = 0; $p < 2; $p++) {
                    $page = ++$pageUidPm;
                    $this->add('tx_powermail_domain_model_page', ['uid' => $page, 'pid' => $site['folder'], 'title' => 'Step ' . $p, 'form' => $form, 'deleted' => $formDeleted ? 1 : 0, 'fields' => 4]);
                    for ($x = 0; $x < 4; $x++) {
                        $field = ++$fieldUid;
                        $this->add('tx_powermail_domain_model_field', ['uid' => $field, 'pid' => $site['folder'], 'title' => 'Field ' . $field, 'marker' => 'field' . $field, 'type' => 'input', 'page' => $page, 'deleted' => $formDeleted || mt_rand(1, 100) <= 10 ? 1 : 0]);
                        $fieldsOfForm[$form][] = $field;
                    }
                }
            }
        }
        $mailUid = 0;
        for ($m = 0; $m < 20000 * $s; $m++) {
            $mail = ++$mailUid;
            $form = mt_rand(1, $formUid);
            $deleted = mt_rand(1, 100) === 1 ? 1 : 0;
            $this->add('tx_powermail_domain_model_mail', ['uid' => $mail, 'pid' => $pages[1 + $form % 3]['folder'], 'form' => $form, 'sender_mail' => 'sender' . $m . '@example.org', 'crdate' => $this->now - $m * 900, 'deleted' => $deleted, 'answers' => 8]);
            foreach ($fieldsOfForm[$form] as $field) {
                $this->add('tx_powermail_domain_model_answer', ['pid' => $pages[1 + $form % 3]['folder'], 'mail' => $mail, 'field' => $field, 'value' => 'Answer ' . $m, 'deleted' => $deleted]);
            }
        }

        // Redirects, the Solr queue, sessions, locks, years of history and log.
        for ($r = 0; $r < 5000 * $s; $r++) {
            $this->add('sys_redirect', ['pid' => 0, 'source_host' => '*', 'source_path' => '/old/' . $r, 'target' => 't3://page?uid=' . (1 + $r % 1000), 'deleted' => $r % 10 === 0 ? 1 : 0]);
        }
        for ($q = 0; $q < 30000 * $s; $q++) {
            $this->add('tx_solr_indexqueue_item', ['root' => 1 + $q % 3, 'item_type' => $q % 2 === 0 ? 'tt_content' : 'tx_news_domain_model_news', 'item_uid' => 1 + $q % 40000, 'indexing_configuration' => 'pages', 'changed' => $this->now, 'errors' => '']);
        }
        for ($i = 0; $i < 2000 * $s; $i++) {
            $this->add('be_sessions', ['ses_id' => 'be' . $i, 'ses_userid' => 10 + $i % 27, 'ses_tstamp' => $i % 2 === 0 ? $this->now - 86400 * 3 : $this->now - 60]);
        }
        for ($i = 0; $i < 20000 * $s; $i++) {
            $this->add('fe_sessions', ['ses_id' => 'fe' . $i, 'ses_tstamp' => $i % 2 === 0 ? $this->now - 86400 * 30 : $this->now - 60]);
        }
        for ($i = 0; $i < 500; $i++) {
            $this->add('sys_lockedrecords', ['userid' => 10 + $i % 27, 'tstamp' => $i < 400 ? $this->now - 86400 : $this->now - 60, 'record_table' => 'tt_content', 'record_uid' => 1 + $i]);
        }
        $history = str_repeat('{"oldRecord":{"header":"An editor\'s old header","bodytext":"Text"},"newRecord":{"header":"A new header"}}', 5);
        for ($i = 0; $i < 150000 * $s; $i++) {
            $this->add('sys_history', ['tstamp' => $this->now - 5 * 365 * 86400 + $i * 1000, 'actiontype' => 1 + $i % 3, 'usertype' => 'BE', 'userid' => 10 + $i % 27, 'tablename' => 'tt_content', 'recuid' => 1 + $i % 40000, 'history_data' => $history]);
        }
        for ($i = 0; $i < 300000 * $s; $i++) {
            $this->add('sys_log', ['tstamp' => $this->now - 5 * 365 * 86400 + $i * 500, 'userid' => 10 + $i % 27, 'action' => 2, 'type' => 1, 'tablename' => 'tt_content', 'recuid' => 1 + $i % 40000, 'details' => 'Record {table}:{uid} was updated', 'log_data' => '{"table":"tt_content"}']);
        }
        $this->flush();
    }

    /**
     * @param array<string, int|string|null> $row
     */
    private function add(string $table, array $row): void
    {
        $this->buffer[$table][] = $row;
        if (count($this->buffer[$table]) >= 2000) {
            $this->flushTable($table);
        }
    }

    private function flush(): void
    {
        foreach (array_keys($this->buffer) as $table) {
            $this->flushTable($table);
        }
    }

    private function flushTable(string $table): void
    {
        $rows = $this->buffer[$table] ?? [];
        unset($this->buffer[$table]);
        if ($rows === []) {
            return;
        }
        $connection = $this->connection($table);
        $this->columns[$table] ??= array_fill_keys(array_map('strtolower', array_keys($connection->createSchemaManager()->listTableColumns($table))), true);
        $columns = [];
        foreach ($rows as $row) {
            foreach (array_keys($row) as $column) {
                if (isset($this->columns[$table][strtolower($column)])) {
                    $columns[$column] = true;
                }
            }
        }
        $columns = array_keys($columns);
        $values = [];
        foreach ($rows as $row) {
            $values[] = '(' . implode(',', array_map(
                static fn(string $column): string => array_key_exists($column, $row)
                    ? (is_int($row[$column]) ? (string)$row[$column] : ($row[$column] === null ? 'NULL' : $connection->quote((string)$row[$column])))
                    : ($column === 'uid' ? 'NULL' : 'DEFAULT'),
                $columns,
            )) . ')';
        }
        $connection->executeStatement(
            // Two random relations can name the same pair: MM tables have it as their primary key.
            'INSERT ' . (str_ends_with($table, '_mm') ? 'IGNORE ' : '') . 'INTO ' . $connection->quoteIdentifier($table) . ' (' . implode(',', array_map($connection->quoteIdentifier(...), $columns)) . ') VALUES ' . implode(',', $values)
        );
    }

    private function referenceIndexBySql(): void
    {
        $insert = static fn(string $select): string => 'INSERT IGNORE INTO sys_refindex (hash, tablename, recuid, field, workspace, ref_table, ref_uid) '
            . 'SELECT MD5(CONCAT_WS(\':\', t, r, f, w, rt, ru)), t, r, f, w, rt, ru FROM (' . $select . ') x';
        foreach ([
            'SELECT \'sys_file_reference\' t, uid r, \'uid_local\' f, 0 w, \'sys_file\' rt, uid_local ru FROM sys_file_reference',
            'SELECT tablenames t, uid_foreign r, fieldname f, 0 w, \'sys_file_reference\' rt, uid ru FROM sys_file_reference',
            'SELECT \'tt_content\' t, uid r, \'l18n_parent\' f, t3ver_wsid w, \'tt_content\' rt, l18n_parent ru FROM tt_content WHERE l18n_parent > 0',
            'SELECT \'tt_content\' t, foreign_table_parent_uid r, \'tx_cleanupfixture_items\' f, 0 w, \'tx_cleanupfixture_item\' rt, uid ru FROM tx_cleanupfixture_item',
            'SELECT \'sys_category\' t, uid_local r, \'items\' f, 0 w, tablenames rt, uid_foreign ru FROM sys_category_record_mm',
            'SELECT tablenames t, uid_foreign r, fieldname f, 0 w, \'sys_category\' rt, uid_local ru FROM sys_category_record_mm',
            'SELECT \'tx_news_domain_model_news\' t, uid_local r, \'tags\' f, 0 w, \'tx_news_domain_model_tag\' rt, uid_foreign ru FROM tx_news_domain_model_news_tag_mm',
            'SELECT \'tx_news_domain_model_news\' t, uid_local r, \'related\' f, 0 w, \'tx_news_domain_model_news\' rt, uid_foreign ru FROM tx_news_domain_model_news_related_mm',
            'SELECT \'pages\' t, uid_local r, \'tags\' f, 0 w, \'tx_blog_domain_model_tag\' rt, uid_foreign ru FROM tx_blog_tag_pages_mm',
            'SELECT \'tx_powermail_domain_model_answer\' t, uid r, \'field\' f, 0 w, \'tx_powermail_domain_model_field\' rt, field ru FROM tx_powermail_domain_model_answer',
            'SELECT \'tx_powermail_domain_model_answer\' t, uid r, \'mail\' f, 0 w, \'tx_powermail_domain_model_mail\' rt, mail ru FROM tx_powermail_domain_model_answer',
            'SELECT \'tx_powermail_domain_model_mail\' t, uid r, \'form\' f, 0 w, \'tx_powermail_domain_model_form\' rt, form ru FROM tx_powermail_domain_model_mail',
            'SELECT \'tx_powermail_domain_model_field\' t, uid r, \'page\' f, 0 w, \'tx_powermail_domain_model_page\' rt, page ru FROM tx_powermail_domain_model_field',
            'SELECT \'tx_powermail_domain_model_page\' t, uid r, \'form\' f, 0 w, \'tx_powermail_domain_model_form\' rt, form ru FROM tx_powermail_domain_model_page',
        ] as $select) {
            $this->connection()->executeStatement($insert($select));
        }
    }

    // ------------------------------------------------------------ measuring

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function timed(string $label, callable $callback): mixed
    {
        gc_collect_cycles();
        memory_reset_peak_usage();
        $memory = memory_get_usage(true);
        $started = microtime(true);
        $result = $callback();
        $this->metrics['steps'][$label] = [
            'seconds' => round(microtime(true) - $started, 1),
            'peak MB' => round(memory_get_peak_usage(true) / 1048576, 1),
            'peak above start MB' => round((memory_get_peak_usage(true) - $memory) / 1048576, 1),
        ];
        fwrite(STDERR, sprintf("%s: %.1f s, peak %.1f MB\n", $label, microtime(true) - $started, memory_get_peak_usage(true) / 1048576));

        return $result;
    }

    /**
     * @return array<string, array{rows: int, bytes: int}>
     */
    private function sizes(): array
    {
        $sizes = [];
        $connection = $this->connection();
        $connection->executeStatement('ANALYZE TABLE ' . implode(', ', array_map($connection->quoteIdentifier(...), $connection->createSchemaManager()->listTableNames())));
        $bytes = [];
        foreach ($connection->executeQuery('SELECT table_name AS t, data_length + index_length AS b FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAllAssociative() as $row) {
            $bytes[(string)$row['t']] = (int)$row['b'];
        }
        foreach ($this->rowCounts() as $table => $rows) {
            if ($rows > 0 || ($bytes[$table] ?? 0) > 65536) {
                $sizes[$table] = ['rows' => $rows, 'bytes' => $bytes[$table] ?? 0];
            }
        }
        ksort($sizes);

        return $sizes;
    }

    /**
     * @param array<string, array{rows: int, bytes: int}> $sizes
     * @return array{tables: int, rows: int, MB: float}
     */
    private function total(array $sizes): array
    {
        return ['tables' => count($this->connection()->createSchemaManager()->listTableNames()), 'rows' => array_sum(array_column($sizes, 'rows')), 'MB' => round(array_sum(array_column($sizes, 'bytes')) / 1048576, 1)];
    }

    /**
     * @param list<string> $tables
     * @return array<string, string>
     */
    private function checksums(array $tables): array
    {
        $result = [];
        foreach ($tables as $table) {
            $row = $this->connection()->executeQuery('CHECKSUM TABLE ' . $table . ' EXTENDED')->fetchAssociative();
            $result[$table] = $this->countRows($table) . '|' . ($row['Checksum'] ?? '');
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    private function plannedFromReport(string $file): array
    {
        $markdown = (string)file_get_contents($file);
        $planned = [];
        $section = strpos($markdown, '### Per table');
        foreach (explode("\n", $section === false ? '' : substr($markdown, $section)) as $line) {
            if (preg_match('/^\| ([a-z0-9_]+) \| \d+ \| (at least )?(\d+) \|/', $line, $match) === 1) {
                $planned[$match[1]] = (int)$match[3];
            }
        }

        return $planned;
    }

    // ------------------------------------------------------------ independent checks

    /**
     * The live rows (deleted = 0) before the run, with what they hang on.
     *
     * @return array<string, array<int, array<string, int|string>>>
     */
    private function liveSnapshot(): array
    {
        $queries = [
            'pages' => 'SELECT uid, pid, l10n_parent AS original, t3ver_wsid AS ws, t3ver_oid AS oid FROM pages WHERE deleted = 0',
            'tt_content' => 'SELECT uid, pid, l18n_parent AS original, t3ver_wsid AS ws, t3ver_oid AS oid FROM tt_content WHERE deleted = 0',
            'sys_file_reference' => 'SELECT uid, pid, uid_foreign AS parent, tablenames AS parent_table FROM sys_file_reference WHERE deleted = 0',
            'tx_cleanupfixture_item' => 'SELECT uid, pid, foreign_table_parent_uid AS parent, \'tt_content\' AS parent_table FROM tx_cleanupfixture_item WHERE deleted = 0',
            'tx_powermail_domain_model_page' => 'SELECT uid, pid, form AS parent, \'tx_powermail_domain_model_form\' AS parent_table FROM tx_powermail_domain_model_page WHERE deleted = 0',
            'tx_powermail_domain_model_field' => 'SELECT uid, pid, page AS parent, \'tx_powermail_domain_model_page\' AS parent_table FROM tx_powermail_domain_model_field WHERE deleted = 0',
            'tx_powermail_domain_model_answer' => 'SELECT uid, pid FROM tx_powermail_domain_model_answer WHERE deleted = 0',
            'tx_powermail_domain_model_mail' => 'SELECT uid, pid FROM tx_powermail_domain_model_mail WHERE deleted = 0',
            'tx_powermail_domain_model_form' => 'SELECT uid, pid FROM tx_powermail_domain_model_form WHERE deleted = 0',
            'tx_news_domain_model_news' => 'SELECT uid, pid FROM tx_news_domain_model_news WHERE deleted = 0',
            'tt_address' => 'SELECT uid, pid FROM tt_address WHERE deleted = 0',
            'tx_blog_domain_model_comment' => 'SELECT uid, pid FROM tx_blog_domain_model_comment WHERE deleted = 0',
            'sys_category' => 'SELECT uid, pid FROM sys_category WHERE deleted = 0',
            'sys_redirect' => 'SELECT uid, pid FROM sys_redirect WHERE deleted = 0',
            'sys_template' => 'SELECT uid, pid FROM sys_template',
            'be_users' => 'SELECT uid, pid FROM be_users WHERE deleted = 0',
        ];
        $snapshot = [];
        foreach ($queries as $table => $query) {
            foreach ($this->connection($table)->executeQuery($query)->fetchAllAssociative() as $row) {
                $snapshot[$table][(int)$row['uid']] = $row;
            }
        }

        return $snapshot;
    }

    /**
     * Live rows that are gone without one of the documented reasons: their
     * page went (or never existed), their inline parent went, their original
     * went (translation), their workspace is deleted or missing, or the live
     * record of a version went.
     *
     * @param array<string, array<int, array<string, int|string>>> $snapshot
     * @return list<string>
     */
    private function unexplainedLiveRemovals(array $snapshot): array
    {
        $exists = function (string $table, int $uid): bool {
            static $cache = [];
            if (!isset($cache[$table])) {
                $cache[$table] = array_fill_keys(array_map('intval', $this->connection($table)->executeQuery('SELECT uid FROM ' . $table)->fetchFirstColumn()), true);
            }

            return isset($cache[$table][$uid]);
        };
        $livingWorkspaces = [0 => true, 1 => true, 4 => true, 5 => true];
        $unexplained = [];
        $explained = [];
        foreach ($snapshot as $table => $rows) {
            foreach ($rows as $uid => $row) {
                if ($exists($table, $uid)) {
                    continue;
                }
                $pid = (int)$row['pid'];
                $reason = match (true) {
                    $pid > 0 && !$exists('pages', $pid) => 'page went',
                    isset($row['parent']) && (int)$row['parent'] > 0 && !$exists((string)$row['parent_table'], (int)$row['parent']) => 'parent went',
                    isset($row['original']) && (int)$row['original'] > 0 && !$exists($table, (int)$row['original']) => 'original went',
                    isset($row['ws']) && !isset($livingWorkspaces[(int)$row['ws']]) => 'workspace deleted or missing',
                    isset($row['oid']) && (int)$row['oid'] > 0 && !$exists($table, (int)$row['oid']) => 'live record went',
                    default => null,
                };
                if ($reason === null) {
                    $unexplained[] = $table . ':' . $uid;
                } else {
                    $explained[$table][$reason] = ($explained[$table][$reason] ?? 0) + 1;
                }
            }
        }
        $this->metrics['live rows removed, by reason'] = $explained;

        return array_slice($unexplained, 0, 50);
    }

    private function answersWithoutField(): int
    {
        return (int)$this->connection()->executeQuery(
            'SELECT COUNT(*) FROM tx_powermail_domain_model_answer a LEFT JOIN tx_powermail_domain_model_field f ON f.uid = a.field WHERE a.field > 0 AND f.uid IS NULL AND a.deleted = 0'
        )->fetchOne();
    }

    private function mailsWithoutForm(): int
    {
        return (int)$this->connection()->executeQuery(
            'SELECT COUNT(*) FROM tx_powermail_domain_model_mail m LEFT JOIN tx_powermail_domain_model_form f ON f.uid = m.form WHERE m.form > 0 AND f.uid IS NULL AND m.deleted = 0'
        )->fetchOne();
    }

    /**
     * Rows still flagged deleted, per table, minus those a documented rule
     * keeps; the rest must be none.
     *
     * @return array<string, int>
     */
    private function unjustifiedDeletedRows(): array
    {
        $justified = [
            'sys_template' => 'SELECT uid FROM sys_template WHERE deleted = 1',
            'tx_powermail_domain_model_field' => 'SELECT f.uid FROM tx_powermail_domain_model_field f WHERE f.deleted = 1 AND EXISTS (SELECT 1 FROM tx_powermail_domain_model_answer a WHERE a.field = f.uid)',
            'tx_powermail_domain_model_page' => 'SELECT p.uid FROM tx_powermail_domain_model_page p WHERE p.deleted = 1 AND EXISTS (SELECT 1 FROM tx_powermail_domain_model_field f WHERE f.page = p.uid)',
            'tx_powermail_domain_model_form' => 'SELECT f.uid FROM tx_powermail_domain_model_form f WHERE f.deleted = 1 AND (EXISTS (SELECT 1 FROM tx_powermail_domain_model_mail m WHERE m.form = f.uid) OR EXISTS (SELECT 1 FROM tx_powermail_domain_model_page p WHERE p.form = f.uid))',
            'sys_category' => 'SELECT c.uid FROM sys_category c WHERE c.deleted = 1 AND EXISTS (SELECT 1 FROM sys_category_record_mm mm WHERE mm.uid_local = c.uid)',
            'tx_news_domain_model_tag' => 'SELECT t.uid FROM tx_news_domain_model_tag t WHERE t.deleted = 1 AND EXISTS (SELECT 1 FROM tx_news_domain_model_news_tag_mm mm JOIN tx_news_domain_model_news n ON n.uid = mm.uid_local WHERE mm.uid_foreign = t.uid)',
            'tx_news_domain_model_news' => 'SELECT n.uid FROM tx_news_domain_model_news n WHERE n.deleted = 1 AND EXISTS (SELECT 1 FROM tx_news_domain_model_news_related_mm mm JOIN tx_news_domain_model_news o ON o.uid IN (mm.uid_local, mm.uid_foreign) AND o.uid <> n.uid WHERE n.uid IN (mm.uid_local, mm.uid_foreign))',
            'tx_blog_domain_model_tag' => 'SELECT t.uid FROM tx_blog_domain_model_tag t WHERE t.deleted = 1 AND EXISTS (SELECT 1 FROM tx_blog_tag_pages_mm mm JOIN pages p ON p.uid = mm.uid_local WHERE mm.uid_foreign = t.uid)',
            'tx_blog_domain_model_author' => 'SELECT a.uid FROM tx_blog_domain_model_author a WHERE a.deleted = 1 AND EXISTS (SELECT 1 FROM tx_blog_post_author_mm mm JOIN pages p ON p.uid = mm.uid_local WHERE mm.uid_foreign = a.uid)',
            'pages' => 'SELECT p.uid FROM pages p WHERE p.deleted = 1',
        ];
        $tables = ['pages', 'tt_content', 'sys_file_reference', 'tx_cleanupfixture_item', 'sys_category', 'tx_news_domain_model_news', 'tx_news_domain_model_tag', 'tt_address',
            'tx_powermail_domain_model_form', 'tx_powermail_domain_model_page', 'tx_powermail_domain_model_field', 'tx_powermail_domain_model_mail', 'tx_powermail_domain_model_answer',
            'tx_blog_domain_model_comment', 'tx_blog_domain_model_tag', 'tx_blog_domain_model_author', 'sys_redirect', 'sys_template', 'be_users', 'sys_workspace'];
        $unjustified = [];
        $kept = [];
        foreach ($tables as $table) {
            $deleted = $this->countRows($table, 'deleted = 1');
            $reason = isset($justified[$table]) ? count($this->connection($table)->executeQuery($justified[$table])->fetchFirstColumn()) : 0;
            if ($table === 'pages') {
                // A deleted page stays only with a live page below it (or a protected row on it or below).
                $reason = $this->deletedPagesWithLiveDescendant();
            }
            if ($reason > 0) {
                $kept[$table] = $reason;
            }
            if ($deleted !== $reason) {
                $unjustified[$table] = $deleted - $reason;
            }
        }
        $this->metrics['rows still flagged deleted, kept for a reason'] = $kept;

        return $unjustified;
    }

    private function deletedPagesWithLiveDescendant(): int
    {
        $pages = $this->connection()->executeQuery('SELECT uid, pid, deleted FROM pages')->fetchAllAssociative();
        $parent = [];
        $deleted = [];
        foreach ($pages as $page) {
            $parent[(int)$page['uid']] = (int)$page['pid'];
            $deleted[(int)$page['uid']] = (int)$page['deleted'] === 1;
        }
        $templates = array_map('intval', $this->connection()->executeQuery('SELECT pid FROM sys_template')->fetchFirstColumn());
        $keep = [];
        foreach ($pages as $page) {
            $uid = (int)$page['uid'];
            if ($deleted[$uid] && !in_array($uid, $templates, true)) {
                continue;
            }
            for ($p = $parent[$uid] ?? 0; $p > 0; $p = $parent[$p] ?? 0) {
                if ($deleted[$p] ?? false) {
                    $keep[$p] = true;
                }
            }
        }

        return count(array_filter(array_keys($keep), static fn(int $uid): bool => $deleted[$uid]));
    }

    /**
     * @return array<string, int>
     */
    private function danglingMmRows(): array
    {
        $checks = [
            'sys_category_record_mm (category)' => 'SELECT COUNT(*) FROM sys_category_record_mm mm LEFT JOIN sys_category c ON c.uid = mm.uid_local WHERE c.uid IS NULL',
            'sys_category_record_mm (content)' => 'SELECT COUNT(*) FROM sys_category_record_mm mm LEFT JOIN tt_content t ON t.uid = mm.uid_foreign WHERE mm.tablenames = \'tt_content\' AND t.uid IS NULL',
            'sys_category_record_mm (news)' => 'SELECT COUNT(*) FROM sys_category_record_mm mm LEFT JOIN tx_news_domain_model_news n ON n.uid = mm.uid_foreign WHERE mm.tablenames = \'tx_news_domain_model_news\' AND n.uid IS NULL',
            'tx_news_domain_model_news_tag_mm' => 'SELECT COUNT(*) FROM tx_news_domain_model_news_tag_mm mm LEFT JOIN tx_news_domain_model_news n ON n.uid = mm.uid_local LEFT JOIN tx_news_domain_model_tag t ON t.uid = mm.uid_foreign WHERE n.uid IS NULL OR t.uid IS NULL',
            'tx_news_domain_model_news_related_mm' => 'SELECT COUNT(*) FROM tx_news_domain_model_news_related_mm mm LEFT JOIN tx_news_domain_model_news a ON a.uid = mm.uid_local LEFT JOIN tx_news_domain_model_news b ON b.uid = mm.uid_foreign WHERE a.uid IS NULL OR b.uid IS NULL',
            'tx_blog_tag_pages_mm' => 'SELECT COUNT(*) FROM tx_blog_tag_pages_mm mm LEFT JOIN pages p ON p.uid = mm.uid_local LEFT JOIN tx_blog_domain_model_tag t ON t.uid = mm.uid_foreign WHERE p.uid IS NULL OR t.uid IS NULL',
        ];
        $dangling = [];
        foreach ($checks as $label => $query) {
            $count = (int)$this->connection()->executeQuery($query)->fetchOne();
            if ($count > 0) {
                $dangling[$label] = $count;
            }
        }

        return $dangling;
    }

    private function staleOwnIndexRows(): int
    {
        $stale = 0;
        foreach ($this->connection()->executeQuery('SELECT DISTINCT tablename FROM sys_refindex')->fetchFirstColumn() as $table) {
            $table = (string)$table;
            $deleted = isset($GLOBALS['TCA'][$table]['ctrl']['delete']) ? ' OR t.' . $GLOBALS['TCA'][$table]['ctrl']['delete'] . ' = 1' : '';
            $stale += (int)$this->connection()->executeQuery(
                'SELECT COUNT(*) FROM sys_refindex r LEFT JOIN ' . $table . ' t ON t.uid = r.recuid WHERE r.tablename = ' . $this->connection()->quote($table) . ' AND (t.uid IS NULL' . $deleted . ')'
            )->fetchOne();
        }

        return $stale;
    }
}
