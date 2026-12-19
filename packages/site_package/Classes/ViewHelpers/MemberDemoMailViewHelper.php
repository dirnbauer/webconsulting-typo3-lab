<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Members\DemoMailbox;
use Webconsulting\SitePackage\Features\Members\DemoMode;

/**
 * The confirmation mail of the visitor who registered in this session.
 */
final class MemberDemoMailViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly DemoMailbox $mailbox) {}

    /**
     * @return array<mixed>|null
     */
    public function render(): ?array
    {
        $request = $this->request();

        return $request !== null && DemoMode::isOn($request) ? $this->mailbox->mail($request) : null;
    }
}
