<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Token;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    #[Query]
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];
        $tokens = $parser->getTokens();
        if (array_is_list($tokens) === false) {
            throw new LogicException('Parser tokens must be indexed in source order.');
        }

        $parentheses = self::parentheses($tokens);
        $diagnostics = [];

        foreach ((new NodeFinder())->findInstanceOf($nodes, BinaryOp::class) as $binaryOp) {
            $enclosing = self::operator($binaryOp);
            if ($enclosing === null) {
                continue;
            }

            $diagnostics = array_merge(
                $diagnostics,
                self::operandDiagnostics($binaryOp, $enclosing, $tokens, $parentheses, $source),
            );
        }

        usort($diagnostics, self::byOffset(...));

        return $diagnostics;
    }

    /**
     * The diagnostics raised by one binary operation's operands.
     *
     * @param list<\PhpParser\Token> $tokens
     * @param array<int, int> $parentheses
     * @return list<stdClass>
     */
    #[Query]
    private static function operandDiagnostics(
        BinaryOp $binaryOp,
        string $enclosing,
        array $tokens,
        array $parentheses,
        string $source
    ): array {
        $operands = [$binaryOp->left, $binaryOp->right];
        $diagnostics = [];
        foreach ($operands as $operand) {
            $operator = self::operator($operand);
            if (
                $operator === null
                || (
                    $operator !== 'instanceof'
                    && self::isConjunction($operator) === self::isConjunction($enclosing)
                )
                || self::isGrouped($operand, $tokens, $parentheses)
            ) {
                continue;
            }

            $offset = $operand->getStartFilePos();
            $newline = strrpos(substr($source, 0, $offset), "\n");
            $diagnostic = new stdClass();
            $diagnostic->offset = $offset;
            $diagnostic->line = $operand->getStartLine();
            $diagnostic->column = ($newline === false) ? $offset + 1 : $offset - $newline;
            $diagnostic->operand = self::excerpt($operand, $tokens);
            $diagnostic->operator = $operator;
            $diagnostic->enclosing = $enclosing;
            $diagnostics[] = $diagnostic;
        }

        return $diagnostics;
    }

    #[Query]
    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    #[Query]
    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }

    #[Query]
    private static function byOffset(stdClass $a, stdClass $b): int
    {
        $left = (property_exists($a, 'offset') && is_int($a->offset)) ? $a->offset : 0;
        $right = (property_exists($b, 'offset') && is_int($b->offset)) ? $b->offset : 0;

        return $left <=> $right;
    }

    #[Query]
    private static function operator(Expr $expression): ?string
    {
        return match (true) {
            $expression instanceof BooleanAnd => '&&',
            $expression instanceof BooleanOr => '||',
            $expression instanceof LogicalAnd => 'and',
            $expression instanceof LogicalOr => 'or',
            $expression instanceof Instanceof_ => 'instanceof',
            default => null,
        };
    }

    #[Query]
    private static function isConjunction(string $operator): bool
    {
        return $operator === '&&' || $operator === 'and';
    }

    /**
     * @param list<Token> $tokens
     * @return array<int, int>
     */
    #[Query]
    private static function parentheses(array $tokens): array
    {
        $stack = [];
        $pairs = [];

        foreach ($tokens as $position => $token) {
            if ($token->id === ord('(')) {
                $stack[] = $position;
            } elseif ($token->id === ord(')') && $stack !== []) {
                $pairs[array_pop($stack)] = $position;
            }
        }

        return $pairs;
    }

    /**
     * @param list<Token> $tokens
     * @param array<int, int> $parentheses
     */
    #[Query]
    private static function isGrouped(Expr $operand, array $tokens, array $parentheses): bool
    {
        $open = $operand->getStartTokenPos() - 1;
        while ($open >= 0 && $tokens[$open]->isIgnorable()) {
            --$open;
        }

        $close = $operand->getEndTokenPos() + 1;
        while (isset($tokens[$close]) && $tokens[$close]->isIgnorable()) {
            ++$close;
        }

        // Parentheses around the enclosing expression do not group this operand.
        return ($parentheses[$open] ?? null) === $close;
    }

    /** @param list<Token> $tokens */
    #[Query]
    private static function excerpt(Expr $operand, array $tokens): string
    {
        $text = '';
        $space = false;

        for ($position = $operand->getStartTokenPos(); $position <= $operand->getEndTokenPos(); ++$position) {
            $token = $tokens[$position];
            if ($token->isIgnorable()) {
                $space = true;
                continue;
            }

            if ($space && $text !== '') {
                $text .= ' ';
            }

            $text .= $token->text;
            $space = false;
        }

        return $text;
    }
}
