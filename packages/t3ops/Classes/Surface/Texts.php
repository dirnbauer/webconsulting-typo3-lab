<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface;

use TYPO3\CMS\Core\Localization\LanguageService;

/** The words for checks. The screen, the API and the command line all take them from here. */
final class Texts
{
    private const CHECKS = 'LLL:EXT:t3ops/Resources/Private/Language/locallang_checks.xlf:';
    private const SCREEN = 'LLL:EXT:t3ops/Resources/Private/Language/locallang.xlf:';

    public static function title(LanguageService $language, string $check): string
    {
        $title = $language->sL(self::CHECKS . 'title.' . $check);
        if ($title !== '') {
            return $title;
        }
        $name = str_contains($check, '.') ? substr($check, strrpos($check, '.') + 1) : $check;
        if (!str_starts_with($check, 'site.reports.')) {
            return self::readable($name);
        }
        return $language->sL(self::CHECKS . 'title.report') . ' · ' . ($language->sL(self::SCREEN . 'report.' . $name)
            ?: self::readable(preg_replace('/(?:statusreport|status|report)$/', '', $name) ?: $name));
    }

    /** @param list<string|int|float|list<string>> $arguments */
    public static function get(LanguageService $language, string $key, array $arguments = []): string
    {
        $text = $language->sL(self::CHECKS . $key);
        if ($text === '') {
            // A site's own check may bring plain text instead of a key.
            return substr($key, strpos($key, '.') + 1);
        }
        $arguments = array_map(static fn($value) => is_array($value) ? self::settings($language, $value) : $value, $arguments);
        try {
            return $arguments ? self::withoutZeros(vsprintf($text, $arguments)) : $text;
        } catch (\ValueError) {
            return $language->sL(self::CHECKS . 'message.error');
        }
    }

    /** "Errors: 2. Warnings: 0." says no more than "Errors: 2.". Only zeros together are news, the good kind. */
    private static function withoutZeros(string $text): string
    {
        return trim((string)preg_replace('/(?<=^|\. )[^.:]+: 0\.(?: |$)/u', '', $text)) ?: trim($text);
    }

    /** The first five are enough to start with. T3 Ops shows them all. */
    private static function settings(LanguageService $language, array $keys): string
    {
        $names = array_map(static fn(string $key) => $language->sL(self::CHECKS . 'setting.' . $key) ?: $key, array_slice($keys, 0, 5));
        return $names ? implode('; ', $names) . (count($keys) > 5 ? '; …' : '.') : '';
    }

    private static function readable(string $name): string
    {
        return ucfirst(str_replace(['_', '-'], ' ', $name));
    }
}
