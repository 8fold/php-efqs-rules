<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\XmlEmitter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class XmlEmitterTest extends TestCase
{
    #[Test]
    public function files_are_projected_in_configuration_order(): void
    {
        $output = $this->render([
            'phpcs' => [
                'files' => ['analysis.php', 'bin', 'packages/php-efqs-rules/src'],
            ],
        ]);

        self::assertStringContainsString(
            "\t<file>analysis.php</file>\n"
            . "\t<file>bin</file>\n"
            . "\t<file>packages/php-efqs-rules/src</file>",
            $output,
        );
    }

    #[Test]
    public function active_conventions_emit_rule_blocks(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
                'Eightfold\\EfqsRules\\FilesMustImportClassNames\\PHPStanRule' => true,
            ],
        ]);

        self::assertStringContainsString(
            '<rule ref="EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses">',
            $output,
        );
        self::assertStringContainsString(
            '<rule ref="EfqsPHPCS.Files.FilesMustImportClassNames">',
            $output,
        );
        self::assertSame(2, substr_count($output, '<exclude-pattern>*/tests/*/Noncompliant.php</exclude-pattern>'));
    }

    #[Test]
    public function type_aware_conventions_without_a_sniff_sit_out(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\TypeAwareConvention\\PHPStanRule' => true,
            ],
        ]);

        self::assertStringNotContainsString('TypeAwareConvention', $output);
        self::assertStringNotContainsString('EfqsPHPCS.', $output);
    }

    #[Test]
    public function category_name_derives_the_phpcs_rule_category(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\TernaryOperatorsMustNotBeNested\\PHPStanRule' => true,
                'Eightfold\\EfqsRules\\FilesMustNotGroupImportedClassNames\\PHPStanRule' => true,
            ],
        ]);

        self::assertStringContainsString(
            '<rule ref="EfqsPHPCS.Operators.TernaryOperatorsMustNotBeNested">',
            $output,
        );
        self::assertStringContainsString(
            '<rule ref="EfqsPHPCS.Files.FilesMustNotGroupImportedClassNames">',
            $output,
        );
    }

    /**
     * @param array{
     *     efqs?: array<string, bool>,
     *     phpcs?: array{files: list<string>}
     * } $overrides
     */
    private function render(array $overrides): string
    {
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';

        $configuration = [
            'efqs' => [],
            'phpcs' => [
                'files' => [],
            ],
            ...$overrides,
        ];

        return (new XmlEmitter())->render($configuration, dirname(__DIR__, 4) . '/bin/phpcs.template.xml');
    }
}
