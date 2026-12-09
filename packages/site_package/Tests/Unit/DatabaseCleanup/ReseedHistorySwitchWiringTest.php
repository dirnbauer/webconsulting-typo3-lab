<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
use Webconsulting\SitePackage\DatabaseCleanup\NullRecordHistoryStore;
use Webconsulting\SitePackage\DatabaseCleanup\ReseedHistorySwitch;

/**
 * Review finding 9: the switch says so when it is on, and ext_localconf.php
 * really wires it (not only apply()).
 */
final class ReseedHistorySwitchWiringTest extends TestCase
{
    private const VARIABLE = ReseedHistorySwitch::ENVIRONMENT_VARIABLE;

    private string|false $before = false;

    protected function setUp(): void
    {
        $this->before = getenv(self::VARIABLE);
    }

    protected function tearDown(): void
    {
        putenv($this->before === false ? self::VARIABLE : self::VARIABLE . '=' . $this->before);
    }

    /**
     * @return array{0: bool, 1: string, 2: array<mixed>}
     */
    private static function applyWith(string|false $value, bool $isCli): array
    {
        putenv($value === false ? self::VARIABLE : self::VARIABLE . '=' . $value);
        $configuration = ['SYS' => ['Objects' => []]];
        $stream = fopen('php://memory', 'w+');
        self::assertIsResource($stream);
        $applied = ReseedHistorySwitch::applyFromEnvironment($configuration, $stream, $isCli);
        rewind($stream);

        return [$applied, (string)stream_get_contents($stream), $configuration];
    }

    public function testOnTheCommandLineTheSwitchIsOnAndSaysSo(): void
    {
        [$applied, $stderr, $configuration] = self::applyWith('1', true);
        self::assertTrue($applied);
        self::assertSame(ReseedHistorySwitch::NOTICE . PHP_EOL, $stderr);
        self::assertSame(['className' => NullRecordHistoryStore::class], $configuration['SYS']['Objects'][RecordHistoryStore::class] ?? null);
    }

    public function testWithoutTheVariableOrInAWebRequestItIsSilentAndOff(): void
    {
        foreach ([[false, true], ['0', true], ['1', false]] as [$value, $isCli]) {
            [$applied, $stderr, $configuration] = self::applyWith($value, $isCli);
            self::assertFalse($applied);
            self::assertSame('', $stderr);
            self::assertSame([], $configuration['SYS']['Objects']);
        }
    }

    public function testExtLocalconfCallsTheSwitchOnEveryBoot(): void
    {
        $code = (string)file_get_contents(__DIR__ . '/../../../ext_localconf.php');
        self::assertMatchesRegularExpression(
            '/^\\\\Webconsulting\\\\SitePackage\\\\DatabaseCleanup\\\\ReseedHistorySwitch::applyFromEnvironment\(\$GLOBALS\[\'TYPO3_CONF_VARS\'\]\);$/m',
            $code,
            'top-level statement, not inside a condition',
        );
    }

    /**
     * The real wiring: the lab's own CLI, booted with and without the variable.
     */
    public function testTheLabCommandLinePrintsTheLineOnlyWithTheVariable(): void
    {
        $root = dirname(__DIR__, 5);
        $binary = $root . '/vendor/bin/typo3';
        if (!is_file($binary) || !is_file($root . '/config/system/settings.php')) {
            self::markTestSkipped('needs a configured TYPO3 installation with config/system/settings.php (run inside the DDEV web container)');
        }
        foreach (['1' => true, '' => false] as $value => $expected) {
            $environment = getenv();
            unset($environment[self::VARIABLE]);
            if ($value !== '') {
                $environment[self::VARIABLE] = (string)$value;
            }
            $process = proc_open([PHP_BINARY, $binary, 'help', 'list'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
            self::assertIsResource($process);
            $stdout = (string)stream_get_contents($pipes[1]);
            $stderr = (string)stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $stderr);
            self::assertStringNotContainsString(ReseedHistorySwitch::NOTICE, $stdout, 'never on stdout');
            if ($expected) {
                self::assertStringContainsString(ReseedHistorySwitch::NOTICE, $stderr);
            } else {
                self::assertStringNotContainsString(ReseedHistorySwitch::NOTICE, $stderr);
            }
        }
    }
}
