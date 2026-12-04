<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures;

use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\IcuI18nTranslator\ValueObjects\Translated;
use Override;

/**
 * Records the languages and the context of each request and translates nothing.
 */
final class RecordingProvider implements TranslatorInterface
{
    /** @var list<array{string, string, null|string}> */
    public array $calls = [];

    #[Override]
    public function translate(array $pattern, string $fromLocale, string $toLocale, ?string $context = null): array
    {
        $this->calls[] = [$fromLocale, $toLocale, $context];

        return $pattern;
    }

    #[Override]
    public function translateWithDetect(array $pattern, string $toLocale, ?string $context = null): Translated
    {
        return new Translated('en', $pattern);
    }

    #[Override]
    public function canTranslate(string $toLocale, ?string $fromLocale = null): bool
    {
        return true;
    }
}
