<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator;

use EugeneErg\Assert\Message;
use EugeneErg\Assert\Messages\TemplateFormatter;
use EugeneErg\IcuI18nTranslator\Exceptions\TranslatorExceptionInterface;
use EugeneErg\IcuI18nTranslator\Translator;
use Override;

/**
 * Messages of eugene-erg/assert in any language: each English template is machine-translated once
 * per language by eugene-erg/icu-i18n-translator, kept in its storage, and filled with the arguments.
 *
 *     $formatter = new IcuMessageFormatter($translator);
 *     $formatter->formatAll($rule->violations($data), 'de');
 */
final class IcuMessageFormatter extends TemplateFormatter
{
    /**
     * @param string      $sourceLocale the language of the templates; messages in it are not sent for translation
     * @param null|string $context      a hint for the translation service
     * @param bool        $fallback     when the translation fails, give the message in the source language instead of throwing
     */
    public function __construct(
        private readonly Translator $translator,
        private readonly string $sourceLocale = 'en',
        private readonly ?string $context = 'validation error message',
        private readonly bool $fallback = true,
    ) {}

    /**
     * @throws TranslatorExceptionInterface when the translation fails and there is no fallback
     */
    #[Override]
    protected function translate(string $template, array $arguments, string $locale): string
    {
        if (strtolower($locale) === strtolower($this->sourceLocale)) {
            return Message::render($template, $arguments);
        }

        try {
            return $this->translator->translateMessage(self::icu($template), $arguments, $locale, $this->sourceLocale, $this->context);
        } catch (TranslatorExceptionInterface $exception) {
            if (!$this->fallback) {
                throw $exception;
            }

            return Message::render($template, $arguments);
        }
    }

    /**
     * The template as an ICU message: its {name} placeholders are ICU arguments already,
     * and an apostrophe, which ICU reads as the start of quoted text, is doubled.
     */
    private static function icu(string $template): string
    {
        return str_replace("'", "''", $template);
    }
}
