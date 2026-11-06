<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Detector;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Diagnostic;
use PhpParser\Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DetectorTest extends TestCase
{
    /** @param list<array{string, string, string}> $expected */
    #[Test]
    #[Group('phpcs')]
    #[Group('phpstan')]
    #[DataProvider('expressions')]
    public function detection_preserves_expression_boundaries_and_literal_content(
        string $expression,
        array $expected,
    ): void {
        $actual = array_map(
            static fn (Diagnostic $diagnostic): array => [
                $diagnostic->operand,
                $diagnostic->operator,
                $diagnostic->enclosing,
            ],
            Detector::detect('<?php ' . $expression . ';'),
        );

        parent::assertSame($expected, $actual);
    }

    /** @return array<string, array{string, list<array{string, string, string}>}> */
    public static function expressions(): array
    {
        return [
            'complete grouping with grouped leaves' => ['(($a) && ($b)) || $c', []],
            'leaf grouping is not composite grouping' => [
                '($a) && ($b) || $c',
                [['($a) && ($b)', '&&', '||']],
            ],
            'whole expression is not operand grouping' => [
                '($a && $b || $c)',
                [['$a && $b', '&&', '||']],
            ],
            'reversed operands' => ['$a || $b && $c', [['$b && $c', '&&', '||']]],
            'independent arguments' => ['verify($a && $b, $c || $d)', []],
            'independent array elements' => ['[$a && $b, $c || $d]', []],
            'conditional delimiters are not operand grouping' => [
                'if ($a && $b || $c) {}',
                [['$a && $b', '&&', '||']],
            ],
            'operator text is not code' => ['"&& ||"', []],
            'literal whitespace is preserved' => [
                '"a  b" === $value && $ready || $admin',
                [['"a  b" === $value && $ready', '&&', '||']],
            ],
            'literal parentheses do not affect grouping' => [
                '"{$value}(" && $ready || $admin',
                [['"{$value}(" && $ready', '&&', '||']],
            ],
            'comments are normalized as whitespace' => [
                '$a && /* rationale */ $b || $c',
                [['$a && $b', '&&', '||']],
            ],
            'grouping comments do not hide parentheses' => [
                '( /* rationale */ $a && $b /* rationale */ ) || $c',
                [],
            ],
            'same conjunction family' => ['$a && $b and $c', []],
            'same disjunction family' => ['$a || $b or $c', []],
            'mixed operator spellings' => ['$a && $b or $c', [['$a && $b', '&&', 'or']]],
            'comparison operand' => ['$age >= 18 && $ready', []],
            'instanceof operand' => [
                '$subject instanceof \stdClass && $ready',
                [['$subject instanceof \stdClass', 'instanceof', '&&']],
            ],
            'grouped instanceof operand' => ['($subject instanceof \stdClass) && $ready', []],
            'negated grouped expression' => ['!($a && $b) || $c', []],
        ];
    }

    #[Test]
    #[Group('phpcs')]
    #[Group('phpstan')]
    public function multiline_diagnostics_locate_the_start_of_the_operand(): void
    {
        $source = "<?php\n\t\$a\n\t&& \$b\n\t|| \$c;";
        $diagnostics = Detector::detect($source);

        parent::assertCount(1, $diagnostics);
        parent::assertSame([2, 2, 7], [
            $diagnostics[0]->line,
            $diagnostics[0]->column,
            $diagnostics[0]->offset,
        ]);
        parent::assertSame('$a && $b', $diagnostics[0]->operand);
    }

    #[Test]
    #[Group('phpcs')]
    #[Group('phpstan')]
    public function invalid_php_is_not_reported_as_compliant(): void
    {
        $this->expectException(Error::class);

        Detector::detect('<?php $a && || $b;');
    }
}
