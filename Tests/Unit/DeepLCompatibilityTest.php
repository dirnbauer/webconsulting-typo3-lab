<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit;

use DeepL\Translator;
use DeepL\TranslatorOptions;
use GuzzleHttp\Psr7\Response;
use Netresearch\NrLlm\Integration\Autotranslate\AutotranslateSettings;
use Netresearch\NrLlm\Integration\Autotranslate\AutotranslateTranslator;
use Netresearch\NrLlm\Service\Feature\TranslationServiceInterface;
use Netresearch\NrVault\Security\TechnicalActorContextInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use ThieleUndKlose\Autotranslate\Translation\DeepLTranslationProvider;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final class DeepLCompatibilityTest extends TestCase
{
    public function testAutotranslateUsesSdkTwoWithoutCallingAnExternalService(): void
    {
        $languages = '[{"lang":"de","name":"German","status":"stable","usable_as_source":true,"usable_as_target":true}]';
        $http = $this->createMock(ClientInterface::class);
        $http->expects(self::exactly(5))->method('sendRequest')->willReturn(
            new Response(200, [], '{"translations":[{"text":"<p>Hallo</p>","detected_source_language":"EN","billed_characters":5}]}'),
            new Response(200, [], '{"glossaries":[]}'),
            new Response(200, [], $languages),
            new Response(200, [], $languages),
            new Response(200, [], '{"character_count":5,"character_limit":100}'),
        );
        $client = new Translator('offline-test', [TranslatorOptions::HTTP_CLIENT => $http]);
        $provider = new DeepLTranslationProvider($client);
        $result = $provider->translate(['<p>Hello</p>'], 'EN', 'DE', true);
        self::assertSame('<p>Hallo</p>', $result[0]->text);
        self::assertSame(5, $result[0]->billedCharacters);
        self::assertSame([], $provider->getGlossaryIds());
        self::assertSame([['German', 'DE']], $provider->getLanguages('source'));
        self::assertSame([['German', 'DE']], $provider->getLanguages('target'));
        self::assertFalse($client->getUsage()->anyCharacterLimitReached());
    }

    public function testNrLlmCanStillOverrideTheLegacyTranslator(): void
    {
        $client = new AutotranslateTranslator(
            $this->createStub(TranslationServiceInterface::class),
            new AutotranslateSettings(new ExtensionConfiguration()),
            $this->createStub(TechnicalActorContextInterface::class),
        );
        $provider = new DeepLTranslationProvider($client);
        self::assertSame([], $provider->getGlossaryIds());
        self::assertNotEmpty($provider->getLanguages('target'));
        self::assertSame('', $provider->translate([''], 'EN', 'DE')[0]->text);
    }
}
