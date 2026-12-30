# eugene-erg/assert-icu-i18n-translator

Messages of [eugene-erg/assert](https://github.com/EugeneErg/Assert) in any language, machine-translated with [eugene-erg/icu-i18n-translator](https://github.com/EugeneErg/icu-i18n-translator).

```bash
composer require eugene-erg/assert-icu-i18n-translator
```

```php
use EugeneErg\AssertIcuI18nTranslator\IcuMessageFormatter;

$formatter = new IcuMessageFormatter($translator);  // an EugeneErg\IcuI18nTranslator\Translator

$formatter->formatAll($rule->violations($data), 'de');
// ["qty muss kleiner als 5 sein", ...]
```

## How it works

Every violation of Assert keeps its message as an English template and its arguments: `{subject} must be less than {limit}` with `qty` and `5`. The formatter sends the template, not the message, to `Translator::translateMessage()`:

- **Once per language.** A template is translated once per language and kept in the storage of the translator. Other values reuse it at no cost.
- **Placeholders stay intact.** `{subject}` and `{limit}` are ICU arguments, so the translator keeps them out of the text it sends to the service.
- **Composite messages.** A violation with alternatives is put together from its translated parts with the `{left} or {right}` and `{left} and {right}` templates.
- **The source language is never sent.** Messages in it are put together locally.

## Options

```php
new IcuMessageFormatter(
    $translator,
    sourceLocale: 'en',                    // the language of the templates
    context: 'validation error message',   // a hint for the translation service
    fallback: true,                        // when the translation fails, give the English message instead of throwing
);
```

The translator needs its repositories and at least one provider (DeepL, Google, an LLM...). See the [ICU i18n translator docs](https://eugeneerg.github.io/docs/icu-i18n/). Field paths such as `items[1].qty` are not translated.

## Development

```bash
composer check   # php-cs-fixer, PHPStan (level max + strict rules), PHPUnit, Infection (100% MSI)
```

What changed in each version: [releases](https://github.com/EugeneErg/assert-icu-i18n-translator/releases).

## License

[MIT](LICENSE)
