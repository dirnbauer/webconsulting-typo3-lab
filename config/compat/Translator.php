<?php

declare(strict_types=1);

namespace DeepL;

/**
 * Autotranslate 3.8 consumes this SDK 1 class and nr-llm subclasses it.
 * The SDK 2 client allows null options, which nr-llm's override cannot accept.
 * Delegate only the operations the Lab integrations use, retaining 1.x signatures.
 */
class Translator
{
    private readonly DeepLClient $client;

    public function __construct(string $authKey, array $options = [])
    {
        $this->client = new DeepLClient($authKey, $options);
    }

    public function translateText($texts, ?string $sourceLang, string $targetLang, array $options = []): TextResult|array
    {
        return $this->client->translateText($texts, $sourceLang, $targetLang, $options);
    }

    public function getUsage(): Usage
    {
        return $this->client->getUsage();
    }

    public function getSourceLanguages(): array
    {
        return $this->client->getSourceLanguages();
    }

    public function getTargetLanguages(): array
    {
        return $this->client->getTargetLanguages();
    }

    public function listGlossaries(): array
    {
        return $this->client->listGlossaries();
    }
}
