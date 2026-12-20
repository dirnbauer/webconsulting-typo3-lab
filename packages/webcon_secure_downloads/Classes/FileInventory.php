<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads;

use Leuchtfeuer\SecureDownloads\Resource\Driver\SecureDownloadsDriver;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Resource\Exception\InsufficientFolderAccessPermissionsException;

final readonly class FileInventory
{
    private const LIMIT = 500;

    public function __construct(
        private ModuleProvider $modules,
        private UriBuilder $uris,
    ) {}

    /** @return array<string, mixed> */
    public function forUser(BackendUserAuthentication $user, int $selectedStorage): array
    {
        $storages = [];
        foreach ($user->getFileStorages() as $storage) {
            if ($storage->getDriverType() === SecureDownloadsDriver::DRIVER_SHORT_NAME && $storage->isBrowsable()) {
                $storages[$storage->getUid()] = $storage;
            }
        }
        $storage = $storages[$selectedStorage] ?? reset($storages);
        if (!$storage) {
            return ['storages' => []];
        }

        $canOpen = $this->modules->getModule('media_management', $user) !== null;
        $roots = $user->isAdmin() ? [$storage->getRootLevelFolder(false)] : array_column($storage->getFileMounts(), 'folder');
        $files = $folders = $types = [];
        $root = null;
        $truncated = false;
        foreach ($roots as $folder) {
            if (!$folder->checkActionPermission('read')) {
                continue;
            }
            $root ??= $folder->getCombinedIdentifier();
            try {
                $children = $folder->getFiles(numberOfItems: self::LIMIT + 1, recursive: true);
            } catch (InsufficientFolderAccessPermissionsException) {
                continue;
            }
            $truncated = $truncated || count($children) > self::LIMIT;
            foreach ($children as $file) {
                if (isset($files[$file->getUid()]) || !$file->checkActionPermission('read')) {
                    continue;
                }
                if (count($files) === self::LIMIT) {
                    $truncated = true;
                    break 2;
                }
                $parent = $file->getParentFolder();
                $path = $parent->getIdentifier();
                $type = strtoupper($file->getExtension());
                $folders[$path] = $path;
                if ($type !== '') {
                    $types[$type] = $type;
                }
                $files[$file->getUid()] = [
                    'name' => $file->getName(),
                    'type' => $type,
                    'size' => $file->getSize(),
                    'modified' => $file->getModificationTime(),
                    'folder' => $path,
                    'folderId' => rawurlencode($parent->getCombinedIdentifier()),
                    'url' => $canOpen ? $this->folderUrl($parent->getCombinedIdentifier()) : null,
                ];
            }
        }
        natcasesort($folders);
        natcasesort($types);
        uasort($files, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return [
            'storages' => $storages,
            'storage' => $storage,
            'rootId' => rawurlencode($root ?? ''),
            'rootUrl' => $canOpen && $root ? $this->folderUrl($root) : null,
            'files' => $files,
            'folders' => $folders,
            'types' => $types,
            'bytes' => array_sum(array_column($files, 'size')),
            'truncated' => $truncated,
        ];
    }

    private function folderUrl(string $identifier): string
    {
        return (string)$this->uris->buildUriFromRoute('media_management', ['id' => $identifier]);
    }
}
