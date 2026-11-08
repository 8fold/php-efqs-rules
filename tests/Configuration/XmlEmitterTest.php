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
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => true,
                'Eightfold\\EfqsRules\\FilesMustImportClassNames\\PHPCSSniff' => true,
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
    public function rule_only_conventions_sit_out(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
            ],
        ]);

        self::assertStringNotContainsString('EfqsPHPCS.', $output);
    }

    #[Test]
    public function false_phpcs_keys_emit_no_rule_block(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => false,
            ],
        ]);

        self::assertStringNotContainsString('EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses', $output);
    }

    #[Test]
    public function category_name_derives_the_phpcs_rule_category(): void
    {
        $output = $this->render([
            'efqs' => [
                'Eightfold\\EfqsRules\\TernaryOperatorsMustNotBeNested\\PHPCSSniff' => true,
                'Eightfold\\EfqsRules\\FilesMustNotGroupImportedClassNames\\PHPCSSniff' => true,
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
