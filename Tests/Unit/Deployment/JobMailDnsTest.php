<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JobMailDnsTest extends TestCase
{
    /** @return iterable<string, array{string, int, string}> */
    public static function answers(): iterable
    {
        yield 'same key split at different boundaries' => ['split', 0, 'OK _dmarc.curt.at'];
        yield 'missing key' => ['missing', 1, 'ns2.test. expected one matching TXT record'];
        yield 'revoked key' => ['revoked', 1, 'ns2.test. expected one matching TXT record'];
        yield 'duplicate records' => ['duplicate', 1, 'ns2.test. expected one matching TXT record'];
        yield 'stale nameserver' => ['stale', 1, 'ns2.test. returned a different TXT record'];
    }

    #[DataProvider('answers')]
    public function testDkimOnEveryNameserver(string $answer, int $exit, string $expected): void
    {
        // Source the real checker with a shell function in place of dig. CI never needs DNS.
        $script = <<<'BASH'
            dig() {
                case "$*" in
                    *"NS curt.at") printf 'ns1.test.\nns2.test.\n' ;;
                    *"TXT curt.at") echo '"unrelated"'; echo '"v=spf1 mx -all"' ;;
                    *"TXT _dmarc.curt.at") echo '"v=DMARC1;p=none;"' ;;
                    *"@ns1.test. TXT default2309._domainkey.curt.at") echo '"v=DKIM1;p=QUJD" "REVG"' ;;
                    *"@ns2.test. TXT default2309._domainkey.curt.at")
                        case "$answer" in
                            split) echo '"v=DKIM1;p=QU" "JDREVG"' ;;
                            missing) return 0 ;;
                            revoked) echo '"v=DKIM1;p="' ;;
                            duplicate) printf '"v=DKIM1;p=QUJDREVG"\n"v=DKIM1;p=QUJDREVG"\n' ;;
                            stale) echo '"v=DKIM1;p=QUJDREVI"' ;;
                        esac ;;
                    *) return 2 ;;
                esac
            }
            source "$checker" 2>&1
            BASH;
        $process = proc_open(['bash', '-c', $script], [1 => ['pipe', 'w']], $pipes, null, [
            'PATH' => (string)getenv('PATH'),
            'checker' => dirname(__DIR__, 3) . '/Build/Scripts/check-job-mail-dns.sh',
            'answer' => $answer,
        ]);
        self::assertIsResource($process);
        $output = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        self::assertSame($exit, proc_close($process), $output);
        self::assertStringContainsString($expected, $output);
        self::assertStringContainsString('default2309._domainkey.curt.at', $output);
    }
}
