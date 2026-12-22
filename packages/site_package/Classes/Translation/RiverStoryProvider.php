<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Translation;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\Yaml\Yaml;
use ThieleUndKlose\Autotranslate\Translation\TranslatedText;
use ThieleUndKlose\Autotranslate\Translation\TranslationProviderInterface;

/**
 * EXT:autotranslate resolves the selected provider as a public service. Only
 * the seed command opens this memory, for one synchronous CLI operation.
 */
#[Autoconfigure(public: true)]
final class RiverStoryProvider implements TranslationProviderInterface
{
    public const SOURCE = __DIR__ . '/../../Resources/Private/Data/Content/autotranslate.yaml';
    private const GERMAN = __DIR__ . '/../../Resources/Private/Data/Content/autotranslate.de.yaml';

    /** @var array<string, string>|null */
    private ?array $memory = null;

    public function withMemory(\Closure $operation): void
    {
        if (PHP_SAPI !== 'cli' || $this->memory !== null) {
            throw new \LogicException('The river story provider is only available to the demo command.');
        }
        $this->memory = $this->readMemory();
        $previous = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate'];
        try {
            $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate']['translationProviderClass'] = self::class;
            $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate']['caching'] = false;
            $operation();
        } finally {
            $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate'] = $previous;
            $this->memory = null;
        }
    }

    /** @return array<string, string> */
    private function readMemory(): array
    {
        $source = Yaml::parseFile(self::SOURCE);
        $german = Yaml::parseFile(self::GERMAN);
        $records = ['page' => $source['page']] + $source['elements'];
        $translations = ['page' => $german['page']] + $german['elements'];
        $memory = [];
        foreach ($translations as $record => $fields) {
            foreach ($fields as $field => $translation) {
                $text = $records[$record][$field] ?? '';
                if ($text === '' || !is_string($translation) || trim($translation) === ''
                    || (isset($memory[$text]) && $memory[$text] !== $translation)) {
                    throw new \RuntimeException('Invalid river story translation for ' . $record . '.' . $field);
                }
                $memory[$text] = $translation;
            }
        }
        return $memory;
    }

    public function translate(array $texts, ?string $sourceLanguage, string $targetLanguage, bool $html = false): array
    {
        if ($this->memory === null || $sourceLanguage !== 'EN' || $targetLanguage !== 'DE') {
            throw new \LogicException('Only the active English to German demo may use this provider.');
        }
        $results = [];
        foreach ($texts as $text) {
            $key = str_replace("\r\n", "\n", $text);
            $translation = $this->memory[$key] ?? throw new \RuntimeException('Text outside the river story memory.');
            $results[] = new TranslatedText($translation, 'EN', 0);
        }
        return $results;
    }

    public function getLanguages(string $type): array
    {
        return $type === 'source' ? [['English', 'EN']] : [['German', 'DE']];
    }

    public function getCacheIdentifier(): string
    {
        return 'sitepackage-autotranslate-river-story';
    }
}
