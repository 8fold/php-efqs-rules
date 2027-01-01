<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale\Diagnostics;

use Eightfold\EfqsRules\AbstractClassesMustDeclareRationale\Message;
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
    private const string SNIFF = 'EfqsPHPCS.Classes.AbstractClassesMustDeclareRationale';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_abstract_classes_have_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');
        $readonly = self::process(__DIR__ . '/ReadonlyCompliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
        parent::assertSame([], $readonly->getErrors());
        parent::assertSame([], $readonly->getWarnings());

        $attribute = self::process(__DIR__ . '/AttributeCompliant.php');

        parent::assertSame([], $attribute->getErrors());
        parent::assertSame([], $attribute->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function each_unrationalized_abstract_class_is_reported(): void
    {
        $file = self::process(__DIR__ . '/Noncompliant.php');

        parent::assertSame(self::expected(Diagnostics::noncompliant()), self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function readonly_abstract_classes_without_rationale_are_reported(): void
    {
        $file = self::process(__DIR__ . '/ReadonlyNoncompliant.php');

        parent::assertSame(self::expected(Diagnostics::readonlyNoncompliant()), self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function concrete_classes_with_abstract_rationale_are_reported(): void
    {
        $file = self::process(__DIR__ . '/MisuseNoncompliant.php');

        parent::assertSame(self::expected(Diagnostics::misuseNoncompliant()), self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    /**
     * @param list<array{line: int, column: int, message: mixed, code: mixed}> $expected
     */
    #[Test]
    #[Group('phpcs')]
    #[DataProvider('attributeNameCases')]
    public function imported_aliased_and_fully_qualified_attributes_are_compliant(
        string $source,
        array $expected,
    ): void {
        [$ruleset, $config] = self::configuration();
        $file = new DummyFile('<?php ' . $source, $ruleset, $config);
        $file->process();

        parent::assertSame($expected, self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    /** @return array<string, array{string, list<array{line: int, column: int, message: mixed, code: mixed}>}> */
    public static function attributeNameCases(): array
    {
        return [
            'imported attribute' => [
                'use Eightfold\\EfqsContracts\\AbstractRationale;'
                    . ' #[AbstractRationale("reason")] abstract class User {}',
                [],
            ],
            'aliased attribute' => [
                'use Eightfold\\EfqsContracts\\AbstractRationale as Rationale;'
                    . ' #[Rationale("reason")] abstract class User {}',
                [],
            ],
            'grouped attribute' => [
                'use Eightfold\\EfqsContracts\\{AbstractRationale as Rationale};'
                    . ' #[Rationale("reason")] abstract class User {}',
                [],
            ],
            'fully qualified attribute' => [
                '#[\\Eightfold\\EfqsContracts\\AbstractRationale("reason")] abstract class User {}',
                [],
            ],
            'imported Attribute marker' => [
                'use Attribute; #[Attribute] abstract class User {}',
                [],
            ],
            'aliased Attribute marker' => [
                'use Attribute as Marker; #[Marker] abstract class User {}',
                [],
            ],
            'fully qualified Attribute marker' => [
                '#[\\Attribute] abstract class User {}',
                [],
            ],
        ];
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

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line→column error matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating line→column error matrix.)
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
