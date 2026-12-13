<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Webconsulting\SitePackage\Social\XThread;

final class XPostsViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('snapshot', 'string', 'Saved posts');
        $this->registerArgument('url', 'string', 'Original link');
    }

    /** @return array<int,array<string,mixed>> */
    public function render(): array
    {
        $posts = json_decode((string)$this->arguments['snapshot'], true);
        $target = XThread::parse((string)$this->arguments['url']);
        if (!$target) {
            return [];
        }
        if (is_array($posts) && $posts !== []) {
            foreach ($posts as $post) {
                if (!XThread::parse($post['url'] ?? '')) {
                    return [];
                }
            }
            return $posts;
        }
        return [['handle' => $target[0], 'url' => "https://x.com/$target[0]/status/$target[1]"]];
    }
}
