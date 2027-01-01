<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone\Diagnostics;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\ClassesShouldBeStandalone\Message;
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

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Classes.ClassesShouldBeStandalone';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_classes_have_no_warnings(): void
    {
        $fixtures = [
            'Compliant.php',
            'ParentClass.php',
            'SubclassRationaleCompliant.php',
            'AbstractOutsideScope.php',
            'AttributeDefinitionOutsideScope.php',
        ];
        foreach ($fixtures as $fixture) {
            $file = self::process(__DIR__ . '/' . $fixture);

            parent::assertSame([], $file->getErrors());
            parent::assertSame([], $file->getWarnings());
        }
    }

    #[Test]
    #[Group('phpcs')]
    #[DataProvider('rationaleNameCases')]
    public function imported_aliased_and_fully_qualified_rationale_attributes_are_compliant(
        string $source
    ): void {
        [$ruleset, $config] = self::configuration(self::SNIFF);
        $file = new DummyFile('<?php ' . $source, $ruleset, $config);
        $file->process();

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    /** @return array<string, array{string}> */
    public static function rationaleNameCases(): array
    {
        return [
            'imported subclass rationale' => [
                'use Eightfold\EfqsContracts\SubclassRationale;' . "\n"
                    . 'abstract class User {}' . "\n"
                    . '#[SubclassRationale("reason")] class Admin extends User {}',
            ],
            'aliased subclass rationale' => [
                'use Eightfold\EfqsContracts\SubclassRationale as Reason;' . "\n"
                    . 'abstract class User {}' . "\n"
                    . '#[Reason("reason")] class Admin extends User {}',
            ],
            'fully qualified subclass rationale' => [
                'abstract class User {}' . "\n"
                    . '#[\\Eightfold\\EfqsContracts\\SubclassRationale("reason")] class Admin extends User {}',
            ],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    public function each_named_non_final_class_without_rationale_is_reported_as_a_warning(): void
    {
        $warnings = [];
        $noncompliantFixtures = ['Noncompliant.php', 'ExtendingNoncompliant.php'];
        foreach ($noncompliantFixtures as $fixture) {
            $warnings = [...$warnings, ...self::warnings(self::process(__DIR__ . '/' . $fixture))];
        }

        parent::assertSame(self::expected(Diagnostics::noncompliant()), $warnings);
    }

    #[Test]
    #[Group('phpcs')]
    public function should_variant_is_silent_when_must_variant_is_active(): void
    {
        [$ruleset, $config] = self::configuration(
            'EfqsPHPCS.Classes.ClassesMustBeStandalone,EfqsPHPCS.Classes.ClassesShouldBeStandalone'
        );
        $file = new DummyFile('<?php class User {}', $ruleset, $config);
        $file->process();

        parent::assertSame([], self::warnings($file));
        parent::assertCount(1, self::errors($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function should_variant_is_silent_on_extends_when_subclass_must_is_active(): void
    {
        [$ruleset, $config] = self::configuration(
            'EfqsPHPCS.Classes.SubclassesMustDeclareRationale,EfqsPHPCS.Classes.ClassesShouldBeStandalone'
        );
        $file = new DummyFile('<?php class User {} class Admin extends User {}', $ruleset, $config);
        $file->process();

        // The extending class belongs to the subclass MUST; the standalone
        // class without extends remains this convention's subject.
        $errors = self::errors($file);
        parent::assertCount(1, $errors);
        $errorMessage = $errors[0]['message'] ?? null;
        parent::assertIsString($errorMessage);
        parent::assertStringContainsString('`Admin`', $errorMessage);
        $warnings = self::warnings($file);
        parent::assertCount(1, $warnings);
        $warningMessage = $warnings[0]['message'] ?? null;
        parent::assertIsString($warningMessage);
        parent::assertStringContainsString('`User`', $warningMessage);
    }

    #[Test]
    #[Group('phpcs')]
    public function should_variant_reports_extends_when_subclass_must_is_inactive(): void
    {
        [$ruleset, $config] = self::configuration(self::SNIFF);
        $file = new DummyFile('<?php class User {} class Admin extends User {}', $ruleset, $config);
        $file->process();

        parent::assertCount(2, self::warnings($file));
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

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line→column report matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating report matrix.)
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
