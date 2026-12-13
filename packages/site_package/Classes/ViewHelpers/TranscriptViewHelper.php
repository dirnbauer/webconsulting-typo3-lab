<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

final class TranscriptViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('content', 'string', 'Timestamped paragraphs', true);
    }

    /** @return array{lead: string, rest: string} */
    public function render(): array
    {
        $text = trim((string)$this->arguments['content']);
        // Split only between complete paragraphs. Keep any other rich text intact.
        $parts = preg_split('~(?<=</p>)\s*(?=<p\b)~i', $text, 2);
        return ['lead' => $parts[0] ?? $text, 'rest' => $parts[1] ?? ''];
    }
}
