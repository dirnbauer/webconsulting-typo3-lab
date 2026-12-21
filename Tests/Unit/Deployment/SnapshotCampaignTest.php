<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;

final class SnapshotCampaignTest extends TestCase
{
    public function testCampaignPathsAndMetadataStayOutOfPublicSnapshots(): void
    {
        $base = sys_get_temp_dir() . '/snapshot-' . bin2hex(random_bytes(6));
        mkdir($base . '/files/TorLander', 0700, true);
        $files = ['TorLander/clip.mp4', 'BOCKI.webp', 'public.webp'];
        try {
            foreach ($files as $file) {
                file_put_contents($base . '/files/' . $file, 'fixture');
            }
            $script = <<<'SH'
                set -euf
                . ./public-snapshot.sh
                base="$1"
                set -- --dir "$base/files"
                for pattern in $SNAPSHOT_PRIVATE_PATHS; do
                    set -- "$@" --exclude "$pattern"
                done
                php make-zip.php "$base/out.zip" "$@" >/dev/null
                printf '%s' "$SNAPSHOT_ROW_FILTERS"
                SH;
            $process = proc_open(
                ['bash', '-c', $script, 'snapshot', $base],
                [1 => ['pipe', 'w']],
                $pipes,
                dirname(__DIR__, 3) . '/Build/Scripts/lib'
            );
            self::assertIsResource($process);
            $filters = (string)stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            self::assertSame(0, proc_close($process));
            $zip = new \ZipArchive();
            self::assertTrue($zip->open($base . '/out.zip'));
            self::assertSame(1, $zip->numFiles);
            self::assertSame('public.webp', $zip->getNameIndex(0));
            $zip->close();
            foreach (['torlander', 'bocki'] as $name) {
                $condition = 'LOWER(identifier) LIKE 0x' . bin2hex('%' . $name . '%');
                self::assertSame(2, substr_count($filters, $condition), 'Check sys_file and sys_file_metadata');
            }
        } finally {
            foreach ($files as $file) {
                unlink($base . '/files/' . $file);
            }
            if (is_file($base . '/out.zip')) {
                unlink($base . '/out.zip');
            }
            rmdir($base . '/files/TorLander');
            rmdir($base . '/files');
            rmdir($base);
        }
    }
}
