<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Jobs;

use ITX\Jobapplications\Domain\Model\Application;
use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Mvc\Request;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;
use Webconsulting\SitePackage\Features\Jobs\ApplicationForm;

final class ApplicationFormTest extends TestCase
{
    #[Test]
    public function successLinkKeepsPostingAndMailStatusWithoutApplicantDetails(): void
    {
        $keep = ['postingUid' => 17, 'problems' => ['problemWithApplicantMail' => true]];
        $query = ['tx_jobapplications_successpage' => $keep + ['firstName' => 'A', 'lastName' => 'B', 'salutation' => 'div'], 'other' => 12];
        $event = new ModifyPageLinkConfigurationEvent([], [], [], $query, '', new ServerRequest());
        (new ApplicationForm())->removeNames($event);
        self::assertSame(['tx_jobapplications_successpage' => $keep, 'other' => 12], $event->getQueryParameters());
    }

    #[Test]
    #[TestWith(['files'])]
    #[TestWith(['cv'])]
    #[TestWith(['cover_letter'])]
    #[TestWith(['testimonials'])]
    #[TestWith(['other_files'])]
    public function anApplicationWithAFileIsRefused(string $field): void
    {
        self::assertSame(403, $this->responseStatus([$field => 'a1b2']));
    }

    #[Test]
    public function anApplicationWithoutAFileGoesOn(): void
    {
        self::assertNull($this->responseStatus(['cv' => '', 'newApplication' => ['firstName' => 'A']]));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function responseStatus(array $arguments): ?int
    {
        $parameters = (new ExtbaseRequestParameters())->setArguments($arguments);
        $request = new Request((new ServerRequest('https://example.org/', 'POST'))->withAttribute('extbase', $parameters));
        $event = new BeforeApplicationProcessedEvent(new Application(), null, $request);
        (new ApplicationForm())->refuseUploads($event);

        return $event->getResponse()?->getStatusCode();
    }
}
