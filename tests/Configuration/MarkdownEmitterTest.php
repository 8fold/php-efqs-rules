<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\MarkdownEmitter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * Pins the conventions-table projection against the live repository: the
 * manifest probes read the real packages/efqs-agents and .github/instructions
 * trees, so a convention changing state (for example the Files* pair gaining
 * published manifests) intentionally updates these expectations.
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class MarkdownEmitterTest extends TestCase
{
    /** @var array<string, bool> deliberately interleaved to prove table grouping */
    private const array REGISTRY = [
        'logicalOperandsMustBeInParentheses' => true,
        'filesMustImportClassNames' => true,
        'abstractClassesMustDeclareRationale' => false,
        'magicMethodsMustNotBeCalledDirectly' => false,
    ];
    #[Test]
    public function conventions_partition_into_the_three_tables(): void
    {
        $output = $this->renderNewReadme();

        $eightfold = strpos($output, '## Eightfold conventions');
        $available = strpos($output, '## Available conventions');
        $consideration = strpos($output, '## Conventions under consideration');
        $logical = strpos($output, 'Logical Operands Must Be In Parentheses');
        $abstract = strpos($output, 'Abstract Classes Must Declare Rationale');
        $files = strpos($output, 'Files Must Import Class Names');
        $magic = strpos($output, 'Magic Methods Must Not Be Called Directly');

        self::assertGreaterThan($eightfold, $logical);
        self::assertLessThan($available, $logical);
        self::assertGreaterThan($available, $abstract);
        self::assertLessThan($consideration, $abstract);
        // The Files* pair published: both now sit in Eightfold conventions.
        self::assertGreaterThan($eightfold, $files);
        self::assertLessThan($available, $files);
        self::assertGreaterThan($available, $magic);
        self::assertLessThan($consideration, $magic);
    }

    #[Test]
    public function rows_carry_the_availability_cells(): void
    {
        $output = $this->renderNewReadme();

        self::assertStringContainsString(
            '| [Logical Operands Must Be In Parentheses]'
                . '(conventions/LogicalOperandsMustBeInParentheses/instructions.md)'
                . ' | available | true | true |',
            $output,
        );
        self::assertStringContainsString(
            '| [Abstract Classes Must Declare Rationale]'
                . '(conventions/AbstractClassesMustDeclareRationale/instructions.md)'
                . ' | available | available | available |',
            $output,
        );
        self::assertStringContainsString(
            '| [Files Must Import Class Names]'
                . '(conventions/FilesMustImportClassNames/instructions.md)'
                . ' | available | true | true |',
            $output,
        );
        self::assertStringContainsString(
            '| [Magic Methods Must Not Be Called Directly]'
                . '(conventions/MagicMethodsMustNotBeCalledDirectly/instructions.md)'
                . ' | available | available | available |',
            $output,
        );
    }

    #[Test]
    public function published_rows_link_and_internal_rows_do_not(): void
    {
        $output = $this->renderNewReadme();

        self::assertStringContainsString(
            '](conventions/LogicalOperandsMustBeInParentheses/instructions.md)',
            $output,
        );
        self::assertStringContainsString(
            '](conventions/FilesMustImportClassNames/instructions.md)',
            $output,
        );
        self::assertStringContainsString(
            '](conventions/MagicMethodsMustNotBeCalledDirectly/instructions.md)',
            $output,
        );
    }

    #[Test]
    public function internal_conventions_render_unlinked_with_internal_agent(): void
    {
        // No live convention is currently internal (proving-ground file but no
        // published manifest), so synthesize one in a temporary repository
        // root: a proving-ground instruction, no packages manifest.
        $root = tempnam(sys_get_temp_dir(), 'efqs-internal-root-');
        if ($root === false || unlink($root) === false) {
            self::fail('Unable to create the temporary repository root.');
        }

        $provingGround = $root . '/.github/instructions';
        if (mkdir($provingGround, 0777, true) === false) {
            self::fail('Unable to create the temporary repository root.');
        }

        file_put_contents($provingGround . '/SyntheticInternal.instructions.md', "---\napplyTo: \"**/*.php\"\n---\n");

        try {
            $output = (new MarkdownEmitter())->render(
                ['efqs' => ['syntheticInternal' => true]],
                $this->writeReadme(),
                'conventions',
                $root,
            );

            self::assertStringContainsString(
                '| Synthetic Internal | internal | unavailable | unavailable |',
                $output,
            );
            self::assertStringNotContainsString('[Synthetic Internal](', $output);
        } finally {
            unlink($provingGround . '/SyntheticInternal.instructions.md');
            rmdir($provingGround);
            rmdir($root . '/.github');
            rmdir($root);
        }
    }

    #[Test]
    public function hand_written_content_and_markers_are_preserved(): void
    {
        $output = $this->renderNewReadme();

        self::assertStringContainsString('Hand-written intro.', $output);
        self::assertStringContainsString('Hand-written outro.', $output);
        self::assertStringContainsString('## Eightfold conventions', $output);
        self::assertStringContainsString('Our note about availability.', $output);
        self::assertStringContainsString('<!-- @conventions:eightfold -->', $output);
        self::assertStringContainsString('<!-- @conventions:available -->', $output);
        self::assertStringContainsString('<!-- @conventions:consideration -->', $output);
    }

    #[Test]
    public function rows_link_to_details_sections_only_when_the_heading_exists(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'efqs-readme-');
        if ($path === false) {
            self::fail('Unable to create a temporary README file.');
        }

        file_put_contents(
            $path,
            "# Package\n\n"
                . "## Eightfold conventions\n\n<!-- @conventions:eightfold -->\n\n"
                . "## Available conventions\n\n<!-- @conventions:available -->\n\n"
                . "## Conventions under consideration\n\n<!-- @conventions:consideration -->\n\n"
                . "## Implementation details\n\n"
                . "### Logical operands MUST be in parentheses\n\nHand-written details.\n",
        );

        try {
            $output = $this->render($path);

            self::assertStringContainsString(
                '](conventions/LogicalOperandsMustBeInParentheses/instructions.md)'
                    . ' ([details](#logical-operands-must-be-in-parentheses))',
                $output,
            );
            self::assertStringNotContainsString(
                '([details](#magic-methods-must-not-be-called-directly))',
                $output,
            );
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function rendering_is_idempotent(): void
    {
        $path = $this->writeReadme();

        try {
            $once = $this->render($path);
            file_put_contents($path, $once);

            self::assertSame($once, $this->render($path));
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function readmes_without_markers_fail_loud(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'efqs-readme-');
        if ($path === false) {
            self::fail('Unable to create a temporary README file.');
        }

        file_put_contents($path, "# Package\n\nNo markers here.\n");

        try {
            $this->render($path);
            self::fail('Expected missing markers to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('@conventions:eightfold', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function adoption_tables_render_state_and_skip_the_master_switch(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'efqs-readme-');
        if ($path === false) {
            self::fail('Unable to create a temporary README file.');
        }

        file_put_contents(
            $path,
            "# Package\n\n"
                . "## Eightfold conventions\n\n<!-- @conventions:eightfold -->\n\n"
                . "## Available conventions\n\n<!-- @conventions:available -->\n\n"
                . "## Conventions under consideration\n\n<!-- @conventions:consideration -->\n\n"
                . "### PHPStan\n\n<!-- @conventions:phpstan-strict -->\n\n"
                . "<!-- @conventions:phpstan-core -->\n\n### Spaze\n",
        );

        try {
            $output = (new MarkdownEmitter())->render(
                [
                    'efqs' => [],
                    'phpstan' => [
                        'core' => ['checkClassCaseSensitivity' => true],
                        'strict' => [
                            // Deliberately unordered: the table sorts by toggle name.
                            'noVariableVariables' => false,
                            'allRules' => false,
                            'disallowedEmpty' => true,
                        ],
                    ],
                ],
                $path,
                'conventions',
                dirname(__DIR__, 4),
            );

            self::assertStringContainsString('| Toggle | State |', $output);
            self::assertStringContainsString('| `disallowedEmpty` | adopted |', $output);
            self::assertStringContainsString('| `noVariableVariables` | pending |', $output);
            self::assertStringNotContainsString('allRules', $output);
            self::assertLessThan(
                strpos($output, '| `noVariableVariables` | pending |'),
                strpos($output, '| `disallowedEmpty` | adopted |'),
            );
            self::assertStringContainsString('| Parameter | State |', $output);
            self::assertStringContainsString('| `checkClassCaseSensitivity` | adopted |', $output);

            file_put_contents($path, $output);
            self::assertSame($output, (new MarkdownEmitter())->render(
                [
                    'efqs' => [],
                    'phpstan' => [
                        'core' => ['checkClassCaseSensitivity' => true],
                        'strict' => [
                            // Deliberately unordered: the table sorts by toggle name.
                            'noVariableVariables' => false,
                            'allRules' => false,
                            'disallowedEmpty' => true,
                        ],
                    ],
                ],
                $path,
                'conventions',
                dirname(__DIR__, 4),
            ));
        } finally {
            unlink($path);
        }
    }

    private function renderNewReadme(): string
    {
        $path = $this->writeReadme();

        try {
            return $this->render($path);
        } finally {
            unlink($path);
        }
    }

    private function render(string $path): string
    {
        require_once dirname(__DIR__, 4) . '/vendor/squizlabs/php_codesniffer/autoload.php';

        return (new MarkdownEmitter())->render(
            ['efqs' => self::REGISTRY],
            $path,
            'conventions',
            dirname(__DIR__, 4),
        );
    }

    private function writeReadme(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'efqs-readme-');
        if ($path === false) {
            self::fail('Unable to create a temporary README file.');
        }

        file_put_contents(
            $path,
            "# Package\n\nHand-written intro.\n\n"
                . "## Eightfold conventions\n\n<!-- @conventions:eightfold -->\n\n"
                . "## Available conventions\n\n<!-- @conventions:available -->\n\n"
                . "Our note about availability.\n\n"
                . "## Conventions under consideration\n\n<!-- @conventions:consideration -->\n\n"
                . "Hand-written outro.\n",
        );

        return $path;
    }
}
