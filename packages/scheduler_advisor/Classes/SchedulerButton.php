<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\Components\ModifyButtonBarEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;

final readonly class SchedulerButton
{
    public function __construct(
        private ComponentFactory $components,
        private UriBuilder $uris,
        private IconFactory $icons,
    ) {}

    #[AsEventListener]
    public function __invoke(ModifyButtonBarEvent $event): void
    {
        if ($event->getRequest()->getAttribute('module')?->getIdentifier() !== 'scheduler') {
            return;
        }
        $buttons = $event->getButtons();
        $buttons[ButtonBar::BUTTON_POSITION_LEFT][30][] = $this->components->createLinkButton()
            ->setHref((string)$this->uris->buildUriFromRoute('scheduler_advisor'))
            ->setIcon($this->icons->getIcon('actions-check', IconSize::SMALL))
            ->setShowLabelText(true)
            ->setTitle($GLOBALS['LANG']->sL('scheduler_advisor.module:title'));
        $event->setButtons($buttons);
    }
}
