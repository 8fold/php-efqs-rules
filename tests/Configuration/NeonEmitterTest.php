<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\NeonEmitter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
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
                'logicalOperandsMustBeInParentheses' => true,
                'inactiveConvention' => false,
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
            "includes:\n    - vendor/example.neon\n\nparameters:",
            (new NeonEmitter())->render([
                ...$configuration,
                'extensions' => ['vendor/example.neon'],
            ]),
        );
    }

    #[Test]
    public function inactive_and_unavailable_conventions_are_not_emitted(): void
    {
        $output = $this->renderWith([
            'logicalOperandsMustBeInParentheses' => true,
            'inactiveConvention' => false,
            'nonexistentConvention' => true,
        ]);

        self::assertStringContainsString(
            "    - Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule",
            $output,
        );
        self::assertStringNotContainsString('inactiveConvention', $output);
        self::assertStringNotContainsString('NonexistentConvention', $output);
        self::assertStringNotContainsString('PHPCSSniff', $output);
    }

    #[Test]
    public function strict_rules_are_nested_and_sections_are_ordered(): void
    {
        $output = $this->renderWith([
            'logicalOperandsMustBeInParentheses' => true,
        ]);

        self::assertStringContainsString("    strictRules:\n        allRules: false", $output);
        self::assertStringContainsString(
            "parameters:\n    level: 10\n    phpVersion: 80500\n    paths:",
            $output,
        );
        self::assertStringContainsString(
            "    excludePaths:\n        - */vendor/*\n    bootstrapFiles:\n        - bootstrap.php\n    ignoreErrors:",
            $output,
        );
        self::assertStringContainsString("\n\nrules:\n", $output);
    }

    #[Test]
    public function bleeding_edge_and_feature_toggles_are_opt_in(): void
    {
        $baseline = (new NeonEmitter())->render($this->configuration());
        self::assertStringNotContainsString('bleedingEdge', $baseline);
        self::assertStringNotContainsString('featureToggles', $baseline);

        $withBoth = (new NeonEmitter())->render([
            ...$this->configuration(),
            'phpstan' => [
                ...$this->configuration()['phpstan'],
                'bleedingEdge' => true,
                'featureToggles' => [
                    'unusedVariable' => true,
                    'internalTag' => false,
                ],
            ],
        ]);

        self::assertStringContainsString(
            "    - vendor/phpstan/phpstan/conf/bleedingEdge.neon\n\nparameters:",
            $withBoth,
        );
        self::assertStringContainsString(
            "    featureToggles:\n        unusedVariable: true\n        internalTag: false",
            $withBoth,
        );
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
            "    - vendor/extension.neon\n    - vendor/preset.neon\n\nparameters:",
            $withExtension,
        );
        self::assertStringContainsString(
            "    disallowedFunctionCalls:\n"
            . "        -\n"
            . "            function: 'exec()'\n"
            . "            allowIn:\n"
            . "                - tests/EffectiveAnalysisTest.php",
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
     *     ignoreErrors: list<array{identifier: string, path: string}>,
     *     efqs: array<string, bool>,
     *     phpstan: array{
     *         core: array<string, bool>,
         *         strict: array<string, bool>,
         *         bleedingEdge?: bool,
         *         featureToggles?: array<string, bool>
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
