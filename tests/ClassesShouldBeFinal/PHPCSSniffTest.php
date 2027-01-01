<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsRules\Tests\ClassesShouldBeFinal\Diagnostics;

use Eightfold\EfqsRules\ClassesShouldBeFinal\Message;
use LogicException;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\DummyFile;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Classes.ClassesShouldBeFinal';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_classes_have_no_warnings(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());

        $file = self::process(__DIR__ . '/AttributeCompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());

        $file = self::process(__DIR__ . '/AbstractCompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    #[DataProvider('attributeNameCases')]
    public function imported_aliased_and_fully_qualified_attribute_classes_are_compliant(string $source): void
    {
        [$ruleset, $config] = self::configuration(self::SNIFF);
        $file = new DummyFile('<?php ' . $source, $ruleset, $config);
        $file->process();

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    /** @return array<string, array{string}> */
    public static function attributeNameCases(): array
    {
        return [
            'imported attribute' => ['use Attribute; #[Attribute] class User {}'],
            'aliased attribute' => ['use Attribute as Marker; #[Marker] class User {}'],
            'fully qualified attribute' => ['#[\\Attribute] class User {}'],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function each_named_non_final_class_is_reported_as_a_warning(): void
    {
        $file = self::process(__DIR__ . '/Noncompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame(self::expected(Diagnostics::noncompliant()), self::warnings($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function readonly_named_non_final_classes_are_reported_as_warnings(): void
    {
        $file = self::process(__DIR__ . '/ReadonlyNoncompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame(self::expected(Diagnostics::readonlyNoncompliant()), self::warnings($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function invalid_php_is_not_reported_as_compliant(): void
    {
        [$ruleset, $config] = self::configuration(self::SNIFF);
        $file = new DummyFile('<?php class;', $ruleset, $config);

        $this->expectException(LogicException::class);

        $file->process();
    }

    #[Test]
    #[Group('phpcs')]
    public function should_variant_is_silent_when_must_variant_is_active(): void
    {
        [$ruleset, $config] = self::configuration(
            'EfqsPHPCS.Classes.ConcreteClassesMustBeFinal,EfqsPHPCS.Classes.ClassesShouldBeFinal'
        );
        $file = new DummyFile('<?php class User {}', $ruleset, $config);
        $file->process();

        parent::assertSame([], self::warnings($file));
        parent::assertCount(1, self::errors($file));
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function errors(File $file): array
    {
        return self::reports($file, false);
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function warnings(File $file): array
    {
        return self::reports($file, true);
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function reports(File $file, bool $warnings): array
    {
        $reports = [];
        $source = $file->getErrors();
        if ($warnings) {
            $source = $file->getWarnings();
        }

        foreach ($source as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line→column error matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating line→column error matrix.)
            foreach ($columns as $column => $entries) {
                if (is_array($entries) === false) {
                    continue;
                }

                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating reports per column. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating reports per column.)
                foreach ($entries as $report) {
                    if (is_array($report) === false) {
                        continue;
                    }

                    $reports[] = [
                        'line' => $line,
                        'column' => $column,
                        'message' => $report['message'] ?? null,
                        'code' => $report['source'] ?? null,
                    ];
                }
            }
        }

        return $reports;
    }

    /**
     * @param list<\stdClass> $diagnostics
     * @return list<array{line: int, column: int, message: string, code: string}>
     */
    private static function expected(array $diagnostics): array
    {
        $expected = [];
        foreach ($diagnostics as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
                || property_exists($diagnostic, 'column') === false
                || is_int($diagnostic->column) === false
            ) {
                throw new LogicException('Diagnostics entries must carry integer line and column values.');
            }

            $expected[] = [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        return $expected;
    }

    private static function process(string $path): LocalFile
    {
        [$ruleset, $config] = self::configuration(self::SNIFF);
        $file = new LocalFile($path, $ruleset, $config);
        $file->process();

        return $file;
    }

    /** @return array{Ruleset, Config} */
    private static function configuration(string $sniffs): array
    {
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';

        if (defined('PHP_CODESNIFFER_CBF') === false) {
            define('PHP_CODESNIFFER_CBF', false);
        }

        if (defined('PHP_CODESNIFFER_VERBOSITY') === false) {
            define('PHP_CODESNIFFER_VERBOSITY', 0);
        }

        class_exists(Tokens::class);

        $standard = dirname(__DIR__, 2) . '/phpcs/EfqsPHPCS/ruleset.xml';
        $config = new Config(['--standard=' . $standard, '--sniffs=' . $sniffs, '--severity=1']);
        $config->cache = false;

        return [new Ruleset($config), $config];
    }
}
