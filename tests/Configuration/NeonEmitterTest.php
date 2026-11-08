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
                'ActiveRule' => true,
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
            'ActiveRule' => true,
            'InactiveRule' => false,
        ]);

        self::assertStringContainsString("\t- ActiveRule", $output);
        self::assertStringNotContainsString('InactiveRule', $output);
    }

    #[Test]
    public function strict_rules_are_nested_and_sections_are_ordered(): void
    {
        $output = $this->renderWith([
            'FirstRule' => true,
            'SecondRule' => true,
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

    /**
     * @param array<string, bool> $efqs
     */
    private function renderWith(array $efqs): string
    {
        return (new NeonEmitter())->render([
            'level' => 10,
            'phpVersion' => 80500,
            'paths' => ['analysis.php'],
            'excludePaths' => ['*/vendor/*'],
            'bootstrapFiles' => ['bootstrap.php'],
            'ignoreErrors' => [],
            'efqs' => $efqs,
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
        ]);
    }
}
