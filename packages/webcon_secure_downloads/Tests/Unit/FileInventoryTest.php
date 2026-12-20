<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use Webconsulting\WebconSecureDownloads\FileInventory;

final class FileInventoryTest extends TestCase
{
    public function testEditorsOnlySeeReadableFilesInTheirMountsOnce(): void
    {
        $mount = $this->createStub(Folder::class);
        $mount->method('getIdentifier')->willReturn('/team/');
        $mount->method('getCombinedIdentifier')->willReturn('2:/team/');
        $mount->method('checkActionPermission')->willReturn(true);
        $allowed = $this->createStub(File::class);
        $allowed->method('checkActionPermission')->willReturn(true);
        $allowed->method('getUid')->willReturn(15);
        $allowed->method('getSize')->willReturn(327);
        $allowed->method('getParentFolder')->willReturn($mount);
        $blocked = $this->createMock(File::class);
        $blocked->method('checkActionPermission')->willReturn(false);
        $blocked->expects(self::never())->method('getName');
        $mount->method('getFiles')->willReturn([$allowed, $blocked]);

        $storage = $this->createMock(ResourceStorage::class);
        $storage->method('getUid')->willReturn(2);
        $storage->method('getDriverType')->willReturn('sdl');
        $storage->method('isBrowsable')->willReturn(true);
        $storage->method('getFileMounts')->willReturn([['folder' => $mount], ['folder' => $mount]]);
        $storage->expects(self::never())->method('getRootLevelFolder');
        $user = $this->createStub(BackendUserAuthentication::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('getFileStorages')->willReturn([$storage]);
        $modules = $this->createStub(ModuleProvider::class);
        $modules->method('getModule')->willReturn(null);

        $data = (new FileInventory($modules, $this->createStub(UriBuilder::class)))->forUser($user, 999);
        self::assertSame([15], array_keys($data['files']));
        self::assertSame(327, $data['bytes']);
        self::assertNull($data['rootUrl']);
        self::assertNull($data['files'][15]['url']);
    }
}
