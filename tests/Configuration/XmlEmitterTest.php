<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\XmlEmitter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class XmlEmitterTest extends TestCase
{
    #[Test]
    public function files_are_projected_in_configuration_order(): void
    {
        $output = $this->render([
            'phpcs' => [
                'files' => ['config.php', 'bin', 'packages/php-efqs-rules/src'],
            ],
        ]);

        self::assertStringContainsString(
            "    <file>config.php</file>\n"
            . "    <file>bin</file>\n"
            . "    <file>packages/php-efqs-rules/src</file>",
            $output,
        );
    }

    #[Test]
    public function active_conventions_emit_rule_blocks(): void
    {
        $output = $this->render([
            'efqs' => [
                'logicalOperandsMustBeInParentheses' => true,
                'filesMustImportClassNames' => true,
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
        self::assertSame(3, substr_count($output, '<exclude-pattern>*/tests/*/*Noncompliant.php</exclude-pattern>'));
        self::assertStringContainsString(
            "        <exclude-pattern>*/tests/*/*Noncompliant.php</exclude-pattern>\n    </rule>",
            $output,
        );
    }

    #[Test]
    public function conventions_without_a_sniff_sit_out(): void
    {
        $output = $this->render([
            'efqs' => [
                'nonexistentConvention' => true,
            ],
        ]);

        self::assertStringNotContainsString('EfqsPHPCS.', $output);
    }

    #[Test]
    public function inactive_conventions_emit_no_rule_block(): void
    {
        $output = $this->render([
            'efqs' => [
                'logicalOperandsMustBeInParentheses' => false,
            ],
        ]);

        self::assertStringNotContainsString('EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses', $output);
    }

    #[Test]
    public function category_name_derives_the_phpcs_rule_category(): void
    {
        $output = $this->render([
            'efqs' => [
                'ternaryOperatorsMustNotBeNested' => true,
                'filesMustNotGroupImportedClassNames' => true,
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

    #[Test]
    public function exclusion_patterns_are_projected_from_configuration(): void
    {
        $output = $this->render([
            'efqs' => [
                'logicalOperandsMustBeInParentheses' => true,
            ],
            'phpcs' => [
                'files' => [],
                'excludePatterns' => ['*/fixtures/*Skip.php'],
            ],
        ]);

        self::assertSame(2, substr_count($output, '<exclude-pattern>*/fixtures/*Skip.php</exclude-pattern>'));
        self::assertStringNotContainsString('Noncompliant', $output);
    }

    /**
     * @param array{
     *     efqs?: array<string, bool>,
     *     phpcs?: array{files: list<string>, excludePatterns?: list<string>}
     * } $overrides
     */
    private function render(array $overrides): string
    {
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';

        $configuration = [
            'efqs' => [],
            ...$overrides,
            'phpcs' => [
                'files' => [],
                'excludePatterns' => ['*/tests/*/*Noncompliant.php'],
                ...($overrides['phpcs'] ?? []),
            ],
        ];

        return (new XmlEmitter())->render($configuration, dirname(__DIR__, 4) . '/bin/phpcs.template.xml');
    }
}
