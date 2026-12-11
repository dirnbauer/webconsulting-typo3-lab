<?php

declare(strict_types=1);

namespace Webconsulting\Lab\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;

/**
 * config/system/secrets-from-environment.php: the environment wins when set,
 * settings.php decides when it is not. Synthetic values only.
 */
final class SecretsFromEnvironmentTest extends TestCase
{
    private const VARIABLES = ['TYPO3_WORKOS_API_KEY', 'TYPO3_WORKOS_CLIENT_ID', 'TYPO3_WORKOS_COOKIE_PASSWORD'];

    private array $savedEnvironment = [];
    private mixed $savedConfiguration = null;

    protected function setUp(): void
    {
        foreach (self::VARIABLES as $name) {
            $this->savedEnvironment[$name] = getenv($name);
            putenv($name);
        }
        $this->savedConfiguration = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $GLOBALS['TYPO3_CONF_VARS'] = [
            'EXTENSIONS' => [
                'workos_auth' => [
                    'apiKey' => 'synthetic-from-settings',
                    'clientId' => 'synthetic-client-from-settings',
                    'cookiePassword' => 'synthetic-cookie-from-settings',
                    'backendEnabled' => true,
                ],
            ],
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnvironment as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
        $GLOBALS['TYPO3_CONF_VARS'] = $this->savedConfiguration;
    }

    private function apply(): array
    {
        require dirname(__DIR__, 3) . '/config/system/secrets-from-environment.php';
        return $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['workos_auth'];
    }

    public function testUnsetEnvironmentLeavesSettingsInCharge(): void
    {
        $before = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['workos_auth'];
        self::assertSame($before, $this->apply());
    }

    public function testEmptyOrBlankVariableIsIgnored(): void
    {
        putenv('TYPO3_WORKOS_API_KEY=');
        putenv('TYPO3_WORKOS_COOKIE_PASSWORD=   ');
        $result = $this->apply();
        self::assertSame('synthetic-from-settings', $result['apiKey']);
        self::assertSame('synthetic-cookie-from-settings', $result['cookiePassword']);
    }

    public function testEnvironmentOverridesEachSettingAndNothingElse(): void
    {
        putenv('TYPO3_WORKOS_API_KEY=synthetic-from-environment');
        putenv('TYPO3_WORKOS_COOKIE_PASSWORD=synthetic-cookie-from-environment');
        $result = $this->apply();
        self::assertSame('synthetic-from-environment', $result['apiKey']);
        self::assertSame('synthetic-cookie-from-environment', $result['cookiePassword']);
        self::assertSame('synthetic-client-from-settings', $result['clientId']);
        self::assertTrue($result['backendEnabled']);
    }

    public function testWorksWithoutAnyWorkosSettings(): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['SYS' => ['sitename' => 'synthetic']];
        putenv('TYPO3_WORKOS_CLIENT_ID=synthetic-client-from-environment');
        $result = $this->apply();
        self::assertSame(['clientId' => 'synthetic-client-from-environment'], $result);
        self::assertSame('synthetic', $GLOBALS['TYPO3_CONF_VARS']['SYS']['sitename']);
    }
}
