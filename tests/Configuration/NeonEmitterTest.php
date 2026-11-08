<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\NeonEmitter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NeonEmitterTest extends TestCase
{
    #[Test]
    public function rendering_is_deterministic(): void
    {
        $configuration = [
            'level' => 10,
            'phpVersion' => 80500,
            'paths' => ['analysis.php'],
            'excludePaths' => ['*/vendor/*'],
            'bootstrapFiles' => ['bootstrap.php'],
            'ignoreErrors' => [],
            'efqs' => [
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => true,
                'InactiveRule' => false,
            ],
            'phpstan' => [
                'core' => [
                    'checkClassCaseSensitivity' => true,
                    'checkInternalClassCaseSensitivity' => true,
                ],
                'strict' => [
                    'allRules' => false,
                    'strictFunctionCalls' => true,
                ],
            ],
            'extensions' => [],
            'disallowedCalls' => [
                'presets' => [],
                'allow' => [],
            ],
        ];
        $emitter = new NeonEmitter();

        self::assertSame($emitter->render($configuration), $emitter->render($configuration));
        self::assertStringContainsString(
            "includes:\n\t- vendor/example.neon\n\nparameters:",
            (new NeonEmitter())->render([
                ...$configuration,
                'extensions' => ['vendor/example.neon'],
            ]),
        );
    }

    #[Test]
    public function false_efqs_entries_are_not_emitted(): void
    {
        $output = $this->renderWith([
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => true,
            'InactiveRule' => false,
        ]);

        self::assertStringContainsString(
            "\t- Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule",
            $output,
        );
        self::assertStringNotContainsString('InactiveRule', $output);
        self::assertStringNotContainsString('PHPCSSniff', $output);
    }

    #[Test]
    public function strict_rules_are_nested_and_sections_are_ordered(): void
    {
        $output = $this->renderWith([
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => true,
        ]);

        self::assertStringContainsString("\tstrictRules:\n\t\tallRules: false", $output);
        self::assertStringContainsString(
            "parameters:\n\tlevel: 10\n\tphpVersion: 80500\n\tpaths:",
            $output,
        );
        self::assertStringContainsString(
            "\texcludePaths:\n\t\t- */vendor/*\n\tbootstrapFiles:\n\t\t- bootstrap.php\n\tignoreErrors:",
            $output,
        );
        self::assertStringContainsString("\n\nrules:\n", $output);
    }

    #[Test]
    public function disallowed_call_presets_and_path_allows_are_emitted(): void
    {
        $output = $this->renderWith([], [
            'exec()' => ['tests/EffectiveAnalysisTest.php'],
        ], ['vendor/preset.neon']);

        $withExtension = (new NeonEmitter())->render([
            ...$this->configuration(),
            'extensions' => ['vendor/extension.neon'],
            'disallowedCalls' => [
                'presets' => ['vendor/preset.neon'],
                'allow' => ['exec()' => ['tests/EffectiveAnalysisTest.php']],
            ],
        ]);
        self::assertStringContainsString(
            "\t- vendor/extension.neon\n\t- vendor/preset.neon\n\nparameters:",
            $withExtension,
        );
        self::assertStringContainsString(
            "\tdisallowedFunctionCalls:\n"
            . "\t\t-\n"
            . "\t\t\tfunction: 'exec()'\n"
            . "\t\t\tallowIn:\n"
            . "\t\t\t\t- tests/EffectiveAnalysisTest.php",
            $output,
        );
    }

    /**
     * @param array<string, bool> $efqs
     * @param array<string, list<string>> $allow
     * @param list<string> $presets
     */
    private function renderWith(array $efqs, array $allow = [], array $presets = []): string
    {
        $configuration = $this->configuration();
        $configuration['efqs'] = $efqs;
        $configuration['disallowedCalls'] = [
            'presets' => $presets,
            'allow' => $allow,
        ];

        return (new NeonEmitter())->render($configuration);
    }

    /**
     * @return array{
     *     level: int,
     *     phpVersion: int,
     *     paths: list<string>,
     *     excludePaths: list<string>,
     *     bootstrapFiles: list<string>,
     *     ignoreErrors: list<array<string, string>>,
     *     efqs: array<string, bool>,
     *     phpstan: array{
     *         core: array<string, bool>,
     *         strict: array<string, bool>
     *     },
     *     extensions: list<string>,
     *     disallowedCalls: array{
     *         presets: list<string>,
     *         allow: array<string, list<string>>
     *     }
     * }
     */
    private function configuration(): array
    {
        return [
            'level' => 10,
            'phpVersion' => 80500,
            'paths' => ['analysis.php'],
            'excludePaths' => ['*/vendor/*'],
            'bootstrapFiles' => ['bootstrap.php'],
            'ignoreErrors' => [],
            'efqs' => [],
            'phpstan' => [
                'core' => [
                    'checkClassCaseSensitivity' => true,
                    'checkInternalClassCaseSensitivity' => true,
                ],
                'strict' => [
                    'allRules' => false,
                    'strictFunctionCalls' => true,
                ],
            ],
            'extensions' => [],
            'disallowedCalls' => [
                'presets' => [],
                'allow' => [],
            ],
        ];
    }
}
