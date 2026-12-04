<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures;

use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\IcuI18nTranslator\ValueObjects\Translated;
use Override;
use LogicException;

/**
 * Can translate nothing.
 */
final class FailingProvider implements TranslatorInterface
{
    #[Override]
    public function translate(array $pattern, string $fromLocale, string $toLocale, ?string $context = null): array
    {
        throw new LogicException('The service is down.');
    }

    #[Override]
    public function translateWithDetect(array $pattern, string $toLocale, ?string $context = null): Translated
    {
        throw new LogicException('Not called.');
    }

    #[Override]
    public function canTranslate(string $toLocale, ?string $fromLocale = null): bool
    {
        return true;
    }
}
