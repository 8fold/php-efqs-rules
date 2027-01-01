<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeNested;

use Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeNested\Diagnostics;

use Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested\Message;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\DummyFile;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Ruleset;
use PHP_CodeSniffer\Util\Tokens;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPCSSniffTest extends TestCase
{
    private const string SNIFF = 'EfqsPHPCS.Operators.TernaryOperatorsMustNotBeNested';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_ternaries_have_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function each_participating_ternary_is_reported_at_its_operator(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            $expected[] = [
                'line' => $diagnostic->line,
                'column' => $diagnostic->column,
                'message' => Message::combined($diagnostic),
                'code' => self::CODE,
            ];
        }

        $file = self::process(__DIR__ . '/Noncompliant.php');

        parent::assertSame($expected, self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function sibling_and_separate_statement_ternaries_are_not_nested(): void
    {
        $cases = [
            '<?php $value = ($a ? "y" : "n") . ($b ? "y" : "n");',
            '<?php if (($a) ? $b : $c) { $value = ($d) ? $e : $f; }',
        ];

        foreach ($cases as $source) {
            $file = self::processSource($source);

            parent::assertSame([], $file->getErrors());
            parent::assertSame([], $file->getWarnings());
        }
    }

    #[Test]
    #[Group('phpcs')]
    public function shorthand_ternary_chains_are_nested(): void
    {
        $file = self::processSource('<?php $value = $a ?: $b ?: $c;');

        parent::assertCount(2, self::errors($file));
        parent::assertSame([], $file->getWarnings());
    }

    /**
     * PHPCS limitation: a sniff cannot refuse suppression, so MUST enforcement
     * depends on the run disabling annotations.
     */
    #[Test]
    #[Group('phpcs')]
    public function suppressions_apply_only_while_annotations_are_enabled(): void
    {
        [$ruleset, $config] = self::configuration();
        $source = '<?php // phpcs:disable ' . self::CODE . "\n"
            . '$value = ($flag) ? (($other) ? true : false) : false;' . "\n";

        $config->annotations = true;
        $enabled = new DummyFile($source, $ruleset, $config);
        $enabled->process();

        $config->annotations = false;
        $disabled = new DummyFile($source, $ruleset, $config);
        $disabled->process();

        parent::assertSame(0, $enabled->getErrorCount());
        parent::assertSame(2, $disabled->getErrorCount());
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

    private static function process(string $path): LocalFile
    {
        [$ruleset, $config] = self::configuration();
        $file = new LocalFile($path, $ruleset, $config);
        $file->process();

        return $file;
    }

    private static function processSource(string $source): DummyFile
    {
        [$ruleset, $config] = self::configuration();
        $file = new DummyFile($source, $ruleset, $config);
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
