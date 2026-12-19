<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Jobs;

use ITX\Jobapplications\Domain\Model\Application;
use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Mvc\Request;
use Webconsulting\SitePackage\Features\Jobs\DiscardApplicantData;

final class DiscardApplicantDataTest extends TestCase
{
    #[Test]
    public function nothingThePersonEnteredIsLeft(): void
    {
        $application = new Application();
        $application->setFirstName('Entered');
        $application->setLastName('Entered');
        $application->setEmail('entered@example.com');
        $application->setPhone('Entered');
        $application->setSalaryExpectation('Entered');
        $application->setMessage('Entered');
        $application->setEarliestDateOfJoining(new \DateTime('2027-03-01'));

        (new DiscardApplicantData())->discard(new BeforeApplicationPersisted($application));

        self::assertSame('Demo', $application->getFirstName());
        self::assertSame('Demo', $application->getLastName());
        self::assertSame('demo@example.org', $application->getEmail());
        self::assertSame('', $application->getPhone() . $application->getSalaryExpectation() . $application->getMessage());
        self::assertNull($application->getEarliestDateOfJoining());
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
        (new DiscardApplicantData())->refuseUploads($event);

        return $event->getResponse()?->getStatusCode();
    }
}
