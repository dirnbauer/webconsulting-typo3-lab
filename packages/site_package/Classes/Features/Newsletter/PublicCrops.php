<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\WebconNewsletter\Transport\ProofImagePublisher;

/** Publish only the missing rendered email crops on the shared fileadmin volume. */
final class PublicCrops extends ProofImagePublisher
{
    public function publish(array $files): bool
    {
        $directory = Environment::getPublicPath() . '/fileadmin/newsletter/proofs';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return false;
        }
        foreach ($files as $name => $bytes) {
            $extension = match ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)) {
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                default => null,
            };
            if ($extension === null || $name !== hash('sha256', $bytes) . $extension) {
                return false;
            }
            $path = $directory . '/' . $name;
            if (is_file($path)) {
                if (file_get_contents($path) !== $bytes) {
                    return false;
                }
                continue;
            }
            $tmp = tempnam($directory, '.crop-');
            if ($tmp === false) {
                return false;
            }
            try {
                if (file_put_contents($tmp, $bytes) !== strlen($bytes) || !chmod($tmp, 0644) || !link($tmp, $path)) {
                    return false;
                }
            } finally {
                unlink($tmp);
            }
        }
        return true;
    }
}
