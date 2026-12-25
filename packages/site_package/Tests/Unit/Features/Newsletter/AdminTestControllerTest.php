<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use Webconsulting\SitePackage\Features\Newsletter\AdminTestController;

final class AdminTestControllerTest extends TestCase
{
    public static function denied(): iterable
    {
        yield 'anonymous' => [0, false, 0, SystemEnvironmentBuilder::REQUESTTYPE_BE];
        yield 'editor' => [3, false, 0, SystemEnvironmentBuilder::REQUESTTYPE_BE];
        yield 'workspace' => [7, true, 1, SystemEnvironmentBuilder::REQUESTTYPE_BE];
        yield 'frontend with admin session' => [7, true, 0, SystemEnvironmentBuilder::REQUESTTYPE_FE];
    }

    #[DataProvider('denied')]
    public function testRejectsBeforeAccessingAnyService(int $uid, bool $admin, int $workspace, int $type): void
    {
        $previous = $GLOBALS['BE_USER'] ?? null;
        try {
            $user = $this->createStub(BackendUserAuthentication::class);
            $user->method('getUserId')->willReturn($uid);
            $user->method('isAdmin')->willReturn($admin);
            $user->workspace = $workspace;
            $GLOBALS['BE_USER'] = $uid ? $user : null;
            $request = (new ServerRequest())->withMethod('POST')->withAttribute('applicationType', $type)
                ->withParsedBody(['issue' => '42', 'adminUid' => '7', 'email' => 'other@example.org']);
            $controller = (new \ReflectionClass(AdminTestController::class))->newInstanceWithoutConstructor();
            self::assertSame(403, $controller->handle($request)->getStatusCode());
        } finally {
            $GLOBALS['BE_USER'] = $previous;
        }
    }
}
