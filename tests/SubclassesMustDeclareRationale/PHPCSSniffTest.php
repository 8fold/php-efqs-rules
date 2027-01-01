<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale\Diagnostics;

use Eightfold\EfqsRules\SubclassesMustDeclareRationale\Message;
use LogicException;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Classes.SubclassesMustDeclareRationale';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_named_and_anonymous_subclasses_have_no_diagnostics(): void
    {
        require_once __DIR__ . '/Parent.php';
        $compliant = self::process(__DIR__ . '/Compliant.php');
        $alias = self::process(__DIR__ . '/AliasCompliant.php');
        $fullyQualified = self::process(__DIR__ . '/FullyQualifiedCompliant.php');
        $anonymous = self::process(__DIR__ . '/AnonymousCompliant.php');
        $abstract = self::process(__DIR__ . '/AbstractOutsideScope.php');

        parent::assertSame([], $compliant->getErrors());
        parent::assertSame([], $compliant->getWarnings());
        parent::assertSame([], $alias->getErrors());
        parent::assertSame([], $alias->getWarnings());
        parent::assertSame([], $fullyQualified->getErrors());
        parent::assertSame([], $fullyQualified->getWarnings());
        parent::assertSame([], $anonymous->getErrors());
        parent::assertSame([], $anonymous->getWarnings());
        parent::assertSame([], $abstract->getErrors());
        parent::assertSame([], $abstract->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function each_unrationalized_subclass_is_reported(): void
    {
        $file = self::process(__DIR__ . '/Noncompliant.php');

        parent::assertSame(self::expected(Diagnostics::noncompliant()), self::errors($file));
        parent::assertSame([], $file->getWarnings());

        $guest = self::process(__DIR__ . '/GuestNoncompliant.php');
        parent::assertSame(self::expected(Diagnostics::guestNoncompliant()), self::errors($guest));
        parent::assertSame([], $guest->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function standalone_classes_with_subclass_rationale_are_reported(): void
    {
        $file = self::process(__DIR__ . '/MisuseNoncompliant.php');

        parent::assertSame(self::expected(Diagnostics::misuseNoncompliant()), self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    /**
     * @param list<stdClass> $diagnostics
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

            $line = $diagnostic->line;
            if (
                property_exists($diagnostic, 'phpcsLine')
                && is_int($diagnostic->phpcsLine)
            ) {
                $line = $diagnostic->phpcsLine;
            }

            $expected[] = [
                'line' => $line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        return $expected;
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function errors(File $file): array
    {
        $errors = [];
        foreach ($file->getErrors() as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line to column error matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating line to column error matrix.)
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }

                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating reports per column. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating reports per column.)
                foreach ($reports as $report) {
                    if (is_array($report) === false) {
                        continue;
                    }

                    $errors[] = [
                        'line' => $line,
                        'column' => $column,
                        'message' => $report['message'] ?? null,
                        'code' => $report['source'] ?? null,
                    ];
                }
            }
        }

        return $errors;
    }

    private static function process(string $path): LocalFile
    {
        [$ruleset, $config] = self::configuration();
        $file = new LocalFile($path, $ruleset, $config);
        $file->process();

        return $file;
    }

    /** @return array{Ruleset, Config} */
    private static function configuration(): array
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
        $config = new Config(['--standard=' . $standard, '--sniffs=' . self::SNIFF, '--severity=1']);
        $config->cache = false;

        return [new Ruleset($config), $config];
    }
}
