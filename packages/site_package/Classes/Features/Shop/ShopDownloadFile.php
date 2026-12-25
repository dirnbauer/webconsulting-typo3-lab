<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;
use WapplerSystems\Commerce\Product\DownloadableLinkRepository;

/** WS Commerce serves the original FAL file only after checking a personal purchase link. */
final readonly class ShopDownloadFile
{
    private const string NAME = 'Nook private purchases';
    private const string DIRECTORY = 'nook-downloads/';
    private const string FILE = 'nook-fjord-1-20.pdf';
    public const string IDENTIFIER = '/' . self::FILE;
    private const string SOURCE = __DIR__ . '/../../../Resources/Private/Data/Shop/' . self::FILE;

    public function __construct(
        private ShopRecords $records,
        private StorageRepository $storages,
    ) {}

    public static function check(): void
    {
        if (!is_readable(self::SOURCE) || file_get_contents(self::SOURCE, false, null, 0, 5) !== '%PDF-') {
            throw new \RuntimeException('Missing or invalid Nook download ' . self::FILE);
        }
    }

    /** Files belong to the default language link, even when its title is translated. */
    public function attach(int $link): void
    {
        $file = $this->file();
        $match = [
            'pid' => Nook::RECORDS, 'tablenames' => DownloadableLinkRepository::TABLE,
            'fieldname' => 'file', 'uid_foreign' => $link, 'sys_language_uid' => 0, 't3ver_wsid' => 0,
        ];
        $existing = $this->records->find('sys_file_reference', $match + ['deleted' => 0]);
        if ($existing !== null) {
            if ((int)$existing['uid_local'] !== $file) {
                throw new \RuntimeException('The Fjord link already references a different file.');
            }
            return;
        }

        $this->records->write([
            'sys_file_reference' => ['NEWplan' => $match + ['uid_local' => $file]],
            DownloadableLinkRepository::TABLE => [$link => ['file' => 'NEWplan']],
        ]);
    }

    private function file(): int
    {
        $directory = Environment::getVarPath() . '/' . self::DIRECTORY;
        GeneralUtility::mkdir_deep($directory);
        $path = realpath($directory);
        $public = realpath(Environment::getPublicPath());
        if ($path === false || $public === false || str_starts_with($path . '/', $public . '/') || is_link($directory . self::FILE)) {
            throw new \RuntimeException('A private Nook storage outside the document root is required.');
        }

        // Relative configuration also works after switching deployment releases.
        $base = PathUtility::getRelativePath(Environment::getPublicPath(), Environment::getVarPath()) . self::DIRECTORY;
        $row = $this->records->find('sys_file_storage', ['pid' => 0, 'name' => self::NAME, 'deleted' => 0]);
        if ($row === null) {
            $uid = $this->records->write(['sys_file_storage' => ['NEWpurchases' => [
                'pid' => 0, 'name' => self::NAME, 'driver' => 'Local',
                'is_online' => 1, 'is_public' => 0, 'is_browsable' => 1, 'is_writable' => 1,
                'configuration' => ['data' => ['sDEF' => ['lDEF' => [
                    'basePath' => ['vDEF' => $base],
                    'pathType' => ['vDEF' => 'relative'],
                    'caseSensitive' => ['vDEF' => '1'],
                ]]]],
            ]]])['NEWpurchases'];
            // Indexing the public images already primed FAL's per-request
            // storage list. ResourceFactory must also see the new storage.
            $this->storages->flush();
            $row = $this->records->find('sys_file_storage', ['uid' => $uid]);
        }
        if ($row === null || $row['driver'] !== 'Local' || $row['is_public'] || !$row['is_online']) {
            throw new \RuntimeException('Check the Nook private storage configuration.');
        }
        $storage = $this->storages->getStorageObject((string)$row['uid'], $row);
        $config = $storage->getConfiguration();
        if ($storage->isPublic() || !$storage->isOnline() || ($config['pathType'] ?? '') !== 'relative' || ($config['basePath'] ?? '') !== $base) {
            throw new \RuntimeException('The Nook storage does not point to the private purchase folder.');
        }

        $target = $directory . self::FILE;
        if (!is_file($target) && !copy(self::SOURCE, $target)) {
            throw new \RuntimeException('Could not store the private Fjord plan.');
        }
        $file = $storage->getFile(self::IDENTIFIER);
        if (!$file instanceof File || $file->getSha1() !== sha1_file(self::SOURCE) || $file->getSha1() !== sha1_file($target)) {
            throw new \RuntimeException('The private Fjord plan differs from the catalogue file.');
        }

        return $file->getUid();
    }
}
