<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsRules\Tests\ChainedConditionsMustBeOnSeparateLines\Diagnostics;
use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\Message;
use Eightfold\EfqsContracts\SubclassRationale;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\DummyFile;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.ControlStructures.ChainedConditionsMustBeOnSeparateLines';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_conditions_have_no_diagnostics(): void
    {
        [$ruleset, $config] = self::configuration();
        $source = file_get_contents(__DIR__ . '/Compliant.php');
        parent::assertIsString($source);
        $file = new DummyFile($source, $ruleset, $config);
        $file->process();

        parent::assertSame([], $file->getErrors());
    }

    #[Test]
    #[Group('phpcs')]
    public function every_chained_condition_is_reported(): void
    {
        [$ruleset, $config] = self::configuration();
        $source = file_get_contents(__DIR__ . '/Noncompliant.php');
        parent::assertIsString($source);
        $file = new DummyFile($source, $ruleset, $config);
        $file->process();

        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $expected[] = [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        parent::assertSame($expected, self::errors($file));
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

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Traversing PHPCS's line-to-column matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Traversing PHPCS's line-to-column matrix.)
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }

                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Traversing PHPCS's reports per column. @phpstan-ignore efqs.loopsShouldNotBeNested (Traversing PHPCS's reports per column.)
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
        $config = new Config([
            '--standard=' . dirname(__DIR__, 2) . '/phpcs/EfqsPHPCS/ruleset.xml',
            '--sniffs=' . self::SNIFF,
        ]);
        $config->cache = false;

        return [new Ruleset($config), $config];
    }
}
