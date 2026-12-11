<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * BackendUserAuthentication::setWorkspace() stores the workspace on the user's
 * record (be_users.workspace_id). On the shared command-line user (_cli_) every
 * other command-line process then starts in that workspace: on 2026-12-06 _cli_
 * sat in workspace 4 from 05:41 to 06:00, a film seeder wrote 64 drafts there
 * and the lab's database cleanup removed nothing. The lab's code switches with
 * setTemporaryWorkspace(), in its own process only.
 *
 * Not scanned: Build/Film/footage/redaktion/workspace-change.php, which stores
 * workspace 20 for a named film editor on purpose (the filmed backend opens
 * there); it never touches _cli_.
 */
final class NoStoredWorkspaceSwitchTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function directories(): array
    {
        return [
            'Classes' => [__DIR__ . '/../../../Classes'],
            'Build/Scripts' => [__DIR__ . '/../../../Build/Scripts'],
            'Build/Film footage scripts (f3)' => [__DIR__ . '/../../../Build/Film/footage/skills-editor-experience'],
        ];
    }

    #[DataProvider('directories')]
    public function testNothingStoresAWorkspaceOnTheBackendUser(string $directory): void
    {
        self::assertDirectoryExists($directory);
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            foreach (token_get_all((string)file_get_contents($file->getPathname())) as $token) {
                if (is_array($token) && $token[0] === T_STRING && $token[1] === 'setWorkspace') {
                    $found[] = basename($file->getPathname()) . ':' . $token[2];
                }
            }
        }

        self::assertSame([], $found, 'use setTemporaryWorkspace(): setWorkspace() stores the workspace on the shared backend user');
    }
}
