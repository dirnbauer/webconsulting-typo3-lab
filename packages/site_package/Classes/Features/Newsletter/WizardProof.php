<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\WebconNewsletter\Backend\Access;
use Webconsulting\WebconNewsletter\Domain\Model\Issue;
use Webconsulting\WebconNewsletter\Transport\SingleTestMail;

/** Keep the extension's local proof setup. In production share the admin module's restricted sender. */
final class WizardProof extends SingleTestMail
{
    public function __construct(
        private readonly SingleTestMail $local,
        private readonly AdminPreview $preview,
        private readonly Access $access,
    ) {}

    public function provider(): string
    {
        return Environment::getContext()->isProduction() ? 'Brevo' : $this->local->provider();
    }

    public function ready(): bool
    {
        // In production address() already verified the dedicated profile.
        return Environment::getContext()->isProduction() || $this->local->ready();
    }

    public function address(Issue $issue): string
    {
        if (!Environment::getContext()->isProduction()) {
            return $this->local->address($issue);
        }
        return $this->eligible($issue) ? $this->preview->address($this->access->userId()) : '';
    }

    public function send(Issue $issue): string
    {
        if (!Environment::getContext()->isProduction()) {
            return $this->local->send($issue);
        }
        return $this->eligible($issue) ? $this->preview->send($this->access->userId(), $issue->uid) : 'failed';
    }

    private function eligible(Issue $issue): bool
    {
        return $this->access->isLive() && $this->access->user()?->isAdmin() && AdminPreview::allowed($issue);
    }
}
