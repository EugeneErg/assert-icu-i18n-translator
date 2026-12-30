<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationRequest;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationResult;
use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\IcuI18nTranslator\ValueObjects\Translated;
use Override;

/**
 * Records the languages and the context of each request and translates nothing.
 */
final class RecordingProvider implements TranslatorInterface
{
    /** @var list<array{null|string, string, null|string}> */
    public array $calls = [];

    #[Override]
    public function translate(TranslationRequest $request): TranslationResult
    {
        $translated = [];

        foreach ($request->texts as $index => $text) {
            $this->calls[] = [$request->fromLocale, $request->toLocale, $text->context];
            $translated[$index] = new Translated($text->pattern);
        }

        return new TranslationResult($translated);
    }

    #[Override]
    public function canTranslate(string $toLocale, ?string $fromLocale = null): bool
    {
        return true;
    }
}
