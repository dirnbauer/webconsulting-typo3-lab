<?php
declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use Webconsulting\SitePackage\Command\SeedFilmsCommand;

/**
 * A corrected caption track keeps its name (film.de.vtt). Added with RENAME it
 * became film.de_01.vtt, and the player, which reads the language from the
 * name, played four "English" tracks (QA crawl of 2026-12-05). The file of the
 * fixture's name is replaced in place instead.
 */
final class SeedFilmsImportTest extends TestCase
{
    private string $fixture;

    private ?string $varPath = null;

    protected function setUp(): void
    {
        // GeneralUtility::tempnam() writes below the var path.
        $this->varPath = sys_get_temp_dir() . '/film-var-' . bin2hex(random_bytes(4));
        mkdir($this->varPath . '/transient', 0777, true);
        Environment::initialize(new ApplicationContext('Testing'), true, true, $this->varPath, $this->varPath, $this->varPath, $this->varPath, __FILE__, 'UNIX');
        $this->fixture = sys_get_temp_dir() . '/film-' . bin2hex(random_bytes(4)) . '.de.vtt';
        file_put_contents($this->fixture, "WEBVTT\n\n00:00.000 --> 00:01.000\nNeu\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->fixture);
    }

    public function testAChangedFileOfTheSameNameIsReplacedInPlace(): void
    {
        $named = self::createStub(File::class);
        $named->method('getSha1')->willReturn('old');
        $storage = $this->storage($named);
        $storage->expects(self::once())->method('replaceFile')->with($named, self::isString());
        $storage->expects(self::never())->method('addFile');

        self::assertSame($named, $this->import($storage));
    }

    public function testAnUnchangedFileOfTheSameNameIsReused(): void
    {
        $named = self::createStub(File::class);
        $named->method('getSha1')->willReturn((string)sha1_file($this->fixture));
        $storage = $this->storage($named);
        $storage->expects(self::never())->method('replaceFile');
        $storage->expects(self::never())->method('addFile');

        self::assertSame($named, $this->import($storage));
    }

    public function testANewFileIsAddedUnderItsName(): void
    {
        $added = self::createStub(File::class);
        $storage = $this->storage(null);
        $storage->expects(self::once())->method('addFile')
            ->with(self::isString(), self::anything(), basename($this->fixture), DuplicationBehavior::RENAME, false)
            ->willReturn($added);

        self::assertSame($added, $this->import($storage));
    }

    private function storage(?File $named): ResourceStorage&\PHPUnit\Framework\MockObject\MockObject
    {
        $folder = self::createStub(Folder::class);
        $folder->method('hasFile')->willReturn($named !== null);
        $storage = $this->createMock(ResourceStorage::class);
        $storage->method('hasFolder')->willReturn(true);
        $storage->method('getFolder')->willReturn($folder);
        $storage->method('getFileInFolder')->willReturn($named);

        return $storage;
    }

    private function import(ResourceStorage $storage): File
    {
        $repository = self::createStub(StorageRepository::class);
        $repository->method('getDefaultStorage')->willReturn($storage);
        $command = new SeedFilmsCommand(self::createStub(ConnectionPool::class), self::createStub(SiteFinder::class), $repository);
        $method = new \ReflectionMethod($command, 'import');

        return $method->invoke($command, $this->fixture, 'film', (string)sha1_file($this->fixture));
    }
}
