<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/** Reuse the backend field and its default. Zero is a saved choice. */
final class MemberGenderViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('value', 'mixed', 'Current gender of the member');
    }

    /**
     * @return array{label: string, items: list<array{value: string, label: string}>, selected: int}
     */
    public function render(): array
    {
        $field = $GLOBALS['TCA']['fe_users']['columns']['gender'];
        return [
            'label' => $field['label'],
            'items' => $field['config']['items'],
            'selected' => (int)($this->arguments['value'] ?? $field['config']['default']),
        ];
    }
}
