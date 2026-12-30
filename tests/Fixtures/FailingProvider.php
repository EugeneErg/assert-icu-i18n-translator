<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationRequest;
use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationResult;
use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use Override;
use LogicException;

/**
 * Can translate nothing.
 */
final class FailingProvider implements TranslatorInterface
{
    #[Override]
    public function translate(TranslationRequest $request): TranslationResult
    {
        throw new LogicException('The service is down.');
    }

    #[Override]
    public function canTranslate(string $toLocale, ?string $fromLocale = null): bool
    {
        return true;
    }
}
