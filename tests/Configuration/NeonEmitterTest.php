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
            'paths' => [['value' => 'src']],
            'rules' => ['ExampleRule'],
        ];
        $emitter = new NeonEmitter();

        self::assertSame($emitter->render($configuration), $emitter->render($configuration));
    }

    #[Test]
    public function comments_are_projected_into_the_output(): void
    {
        $output = (new NeonEmitter())->render([
            'bootstrapFiles' => [
                [
                    'value' => 'vendor/example.php',
                    'comment' => 'Required before analysis workers start.',
                ],
            ],
            'ignoreErrors' => [
                [
                    'identifier' => 'example.error',
                    'path' => 'tests/Example.php',
                    'comment' => 'This fixture intentionally exercises the error.',
                ],
            ],
        ]);

        self::assertStringContainsString(
            "\t\t# Required before analysis workers start.\n\t\t- vendor/example.php",
            $output,
        );
        self::assertStringContainsString(
            "\t\t# This fixture intentionally exercises the error.\n\t\t-\n\t\t\tidentifier: example.error",
            $output,
        );
    }

    #[Test]
    public function sections_follow_the_central_configuration_order(): void
    {
        $output = (new NeonEmitter())->render([
            'level' => 10,
            'paths' => [['value' => 'src']],
            'bootstrapFiles' => [['value' => 'bootstrap.php']],
            'rules' => ['ExampleRule'],
        ]);

        self::assertLessThan(
            strpos($output, "\tbootstrapFiles:"),
            strpos($output, "\tpaths:"),
        );
        self::assertLessThan(strpos($output, 'rules:'), strpos($output, 'parameters:'));
    }
}
