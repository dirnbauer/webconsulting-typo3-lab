<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\ServerRequest;
use Webconsulting\WebconOpenData\Api\ExportEndpoint;
use Webconsulting\WebconOpenData\Token\MemberAccess;
use Webconsulting\WebconOpenData\Token\TokenStore;

final class RequestTest extends TestCase
{
    #[Test]
    public function onlyBoundedPaginationIsAccepted(): void
    {
        self::assertSame([0, 500], ExportEndpoint::page([]));
        self::assertSame([500, 10], ExportEndpoint::page(['offset' => '500', 'limit' => '10']));
        foreach ([['limit' => '501'], ['limit' => '0'], ['offset' => '-1'], ['offset' => '1000000'],
            ['limit' => ['1']], ['offset' => '1.5'], ['fl' => '*'], ['q' => '*:*'], ['token' => 'ignored']] as $params) {
            self::assertNull(ExportEndpoint::page($params));
        }
    }

    #[Test]
    public function secretsCanOnlyComeFromOneUnambiguousHeader(): void
    {
        $request = (new ServerRequest())->withQueryParams(['token' => 'query', 'bearertoken' => 'query']);
        self::assertSame('', ExportEndpoint::secret($request));
        self::assertNull(MemberAccess::owner($request));
        $bearer = $request->withHeader('Authorization', 'bearer example');
        self::assertSame('example', ExportEndpoint::secret($bearer));
        self::assertSame('', ExportEndpoint::secret($bearer->withHeader('X-Open-Data-Token', 'duplicate')));
        $basic = $request->withHeader('Authorization', 'Basic example');
        self::assertSame('', ExportEndpoint::secret($basic));
        self::assertSame('separate', ExportEndpoint::secret($basic->withHeader('X-Open-Data-Token', 'separate')));
    }

    #[Test]
    public function tokenNamesAreBoundedAndCannotIncludeControlCharacters(): void
    {
        self::assertTrue(TokenStore::validLabel('Veranstaltungskalender für Wien'));
        self::assertTrue(TokenStore::validLabel(str_repeat('街', 60)));
        self::assertFalse(TokenStore::validLabel('   '));
        self::assertFalse(TokenStore::validLabel("line\nbreak"));
        self::assertFalse(TokenStore::validLabel(str_repeat('x', 61)));
    }
}
