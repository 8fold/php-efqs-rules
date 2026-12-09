<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsShouldNotBeDeclaredInsideClosures;

use Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures\Message;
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
    private const string SNIFF = 'EfqsPHPCS.ControlStructures.LoopsShouldNotBeDeclaredInsideClosures';

    private const string CODE = self::SNIFF . '.Diagnostic';

    #[Test]
    #[Group('phpcs')]
    public function compliant_callable_iteration_has_no_diagnostics(): void
    {
        $file = self::process(__DIR__ . '/Compliant.php');

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function named_function_declared_inside_a_closure_has_no_diagnostic(): void
    {
        $source = <<<'PHP'
<?php
$callback = static function (): void {
    function nestedNamedFunction(): void
    {
        // Named function boundary is nearest; the enclosing closure is not the target.
        for ($index = 0; $index < random_int(0, 1); ++$index) {
            break;
        }
    }
};
PHP;

        $file = self::processSource($source);

        parent::assertSame([], $file->getErrors());
        parent::assertSame([], $file->getWarnings());
    }

    #[Test]
    #[Group('phpcs')]
    public function each_literal_loop_inside_a_closure_is_reported_at_its_keyword(): void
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

        parent::assertSame([], $file->getErrors());
        parent::assertSame($expected, self::warnings($file));
    }

    #[Test]
    #[Group('phpcs')]
    public function suppressions_apply_to_the_should_warning(): void
    {
        $source = '<?php // phpcs:disable ' . self::CODE . "\n"
            . '$callback = static function (): void { foreach ([] as $value) {} };' . "\n";

        [$ruleset, $config] = self::configuration();
        $file = new DummyFile($source, $ruleset, $config);
        $file->process();

        parent::assertSame([], self::warnings($file));
    }

    /**
     * @return list<array{line: int, column: int, message: mixed, code: mixed}>
     */
    private static function warnings(File $file): array
    {
        $warnings = [];
        // phpcs:disable EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic
        foreach ($file->getWarnings() as $line => $columns) {
            if (is_array($columns) === false) {
                continue;
            }
            // @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating nested warning matrix levels.)
            foreach ($columns as $column => $reports) {
                if (is_array($reports) === false) {
                    continue;
                }
                // @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating nested warning matrix levels.)
                foreach ($reports as $report) {
                    if (is_array($report) === false) {
                        continue;
                    }
                    $warnings[] = [
                        'line' => $line,
                        'column' => $column,
                        'message' => $report['message'] ?? null,
                        'code' => $report['source'] ?? null,
                    ];
                }
            }
        }
        // phpcs:enable EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic

        return $warnings;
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
