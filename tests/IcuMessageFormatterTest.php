<?php

declare(strict_types=1);

namespace EugeneErg\AssertIcuI18nTranslator\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertIcuI18nTranslator\IcuMessageFormatter;
use EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures\FailingProvider;
use EugeneErg\AssertIcuI18nTranslator\Tests\Fixtures\RecordingProvider;
use EugeneErg\IcuI18nTranslator\Exceptions\TranslatorExceptionInterface;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryGroupRepository;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryGroupTranslateRepository;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryPathRepository;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryStore;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryTranslateRepository;
use EugeneErg\IcuI18nTranslator\Testing\InMemoryTranslator;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\ICUMessageFormatParser\Parser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use LogicException;

/**
 * @internal
 */
#[CoversClass(IcuMessageFormatter::class)]
final class IcuMessageFormatterTest extends TestCase
{
    private const array RU = [
        ' must be less than ' => ' должно быть меньше ',
        ' must exist' => ' должно существовать',
        ' or ' => ' или ',
        ' and ' => ' и ',
        "isn't" => 'не',
    ];

    public function testTranslatesTheTemplate(): void
    {
        $memory = new InMemoryTranslator(dictionary: self::RU);
        $formatter = new IcuMessageFormatter($memory->translator);

        self::assertSame(
            ['qty должно быть меньше 5'],
            $formatter->formatAll(Assert::key('qty')->lessThan(5)->violations(['qty' => 7]), 'ru'),
        );
        self::assertSame(['{0} must be less than {1}'], $memory->machine->requests);
    }

    public function testATemplateIsTranslatedOncePerLanguage(): void
    {
        $memory = new InMemoryTranslator(dictionary: self::RU);
        $formatter = new IcuMessageFormatter($memory->translator);
        $rule = Assert::key('qty')->lessThan(5);

        self::assertSame('a должно быть меньше 5', $formatter->format(self::only($rule->violations(['qty' => 7]), 'a'), 'ru'));
        self::assertSame('qty должно быть меньше 5', $formatter->format(self::only($rule->violations(['qty' => 9])), 'ru'));
        self::assertCount(1, $memory->machine->requests);
    }

    public function testTheSourceLanguageIsNotSent(): void
    {
        $memory = new InMemoryTranslator(dictionary: self::RU);
        $violation = self::only(Assert::key('qty')->lessThan(5)->violations(['qty' => 7]));

        self::assertSame('qty must be less than 5', (new IcuMessageFormatter($memory->translator))->format($violation, 'en'));
        self::assertSame('qty must be less than 5', (new IcuMessageFormatter($memory->translator))->format($violation, 'EN'));
        self::assertSame('qty must be less than 5', (new IcuMessageFormatter($memory->translator, 'DE'))->format($violation, 'de'));
        self::assertSame([], $memory->machine->requests);
        self::assertSame([], $memory->store->groups, 'nothing is stored for the source language');
    }

    public function testTheSourceLanguageIsPassedOn(): void
    {
        $recording = new RecordingProvider();
        $memory = new InMemoryTranslator(dictionary: self::RU, providers: [$recording]);

        (new IcuMessageFormatter($memory->translator, 'de'))->format(self::only(Assert::key('qty')->lessThan(5)->violations(['qty' => 7])), 'ru');

        self::assertSame([['de', 'ru', 'validation error message']], $recording->calls);
    }

    public function testContext(): void
    {
        $recording = new RecordingProvider();
        $memory = new InMemoryTranslator(dictionary: self::RU, providers: [$recording]);
        $violation = self::only(Assert::key('qty')->lessThan(5)->violations(['qty' => 7]));

        (new IcuMessageFormatter($memory->translator, context: 'form field error'))->format($violation, 'ru');
        (new IcuMessageFormatter($memory->translator, context: null))->format($violation, 'de');

        self::assertSame([['en', 'ru', 'form field error'], ['en', 'de', null]], $recording->calls);
    }

    public function testApostrophesStayText(): void
    {
        $memory = new InMemoryTranslator(dictionary: self::RU);
        $violation = Violation::of('custom', [], new Message("{subject} isn't '{what}'", ['subject' => 'x', 'what' => 'ok']));

        self::assertSame("x не 'ok'", (new IcuMessageFormatter($memory->translator))->format($violation, 'ru'));
        self::assertSame("x isn't 'ok'", (new IcuMessageFormatter($memory->translator))->format($violation, 'en'));
    }

    public function testAlternatives(): void
    {
        $memory = new InMemoryTranslator(dictionary: self::RU);
        $rule = Assert::any(Assert::key('a')->exists(), Assert::key('b')->lessThan(1));

        self::assertSame(['a должно существовать или b должно быть меньше 1'], (new IcuMessageFormatter($memory->translator))->formatAll($rule->violations(['b' => 2]), 'ru'));
    }

    public function testFailureFallsBackToTheSource(): void
    {
        $violation = self::only(Assert::key('qty')->lessThan(5)->violations(['qty' => 7]));

        self::assertSame('qty must be less than 5', (new IcuMessageFormatter(self::failing()))->format($violation, 'ru'));
    }

    public function testFailureWithoutFallback(): void
    {
        $violation = self::only(Assert::key('qty')->lessThan(5)->violations(['qty' => 7]));

        $this->expectException(TranslatorExceptionInterface::class);

        (new IcuMessageFormatter(self::failing(), fallback: false))->format($violation, 'ru');
    }

    /**
     * A translator whose only provider fails.
     */
    private static function failing(): Translator
    {
        $store = new InMemoryStore();
        $groups = new InMemoryGroupRepository($store);
        $translates = new InMemoryTranslateRepository($store);
        $paths = new InMemoryPathRepository($store);

        return new Translator(
            readGroupRepository: $groups,
            writeGroupRepository: $groups,
            readTranslateRepository: $translates,
            writeTranslateRepository: $translates,
            writeGroupTranslateRepository: new InMemoryGroupTranslateRepository($store),
            readPathRepository: $paths,
            writePathRepository: $paths,
            parser: new Parser(),
            translators: [new FailingProvider()],
            formatters: [],
        );
    }

    /**
     * @param list<Violation> $violations
     */
    private static function only(array $violations, ?string $subject = null): Violation
    {
        if (\count($violations) !== 1) {
            throw new LogicException('Expected one violation.');
        }

        $violation = $violations[0];

        return $subject === null ? $violation : Violation::of(
            $violation->code,
            $violation->path,
            new Message($violation->template, ['subject' => $subject] + $violation->arguments),
        );
    }
}
