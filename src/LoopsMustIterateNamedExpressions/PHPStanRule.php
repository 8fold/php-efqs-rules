<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustIterateNamedExpressions;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsMustIterateNamedExpressions\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;

/**
 * Detection is AST-based: a loop is reported when a direct header expression
 * is an anonymous array literal.
 *
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared MUST analyzer base that owns diagnostic emission.')]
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
        $diagnostics = [];

        foreach ($nodes as $topLevelNode) {
            self::visit($topLevelNode, $diagnostics);
        }

        usort(
            $diagnostics,
            static fn (stdClass $left, stdClass $right): int => $left->offset <=> $right->offset,
        );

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

    /**
     * @param array<int, stdClass> $diagnostics
     */
    #[Command]
    private static function visit(Node $node, array &$diagnostics): void
    {
        $loop = self::loopName($node);
        if ($loop !== null && self::hasAnonymousHeaderArray($node)) {
            $diagnostic = new stdClass();
            $diagnostic->offset = $node->getStartFilePos();
            $diagnostic->line = $node->getStartLine();
            $diagnostic->loop = $loop;
            $diagnostics[] = $diagnostic;
        }

        foreach ($node->getSubNodeNames() as $name) {
            self::visitValue($node->{$name}, $diagnostics);
        }
    }

    /**
     * @param mixed $value
     * @param array<int, stdClass> $diagnostics
     */
    #[Command]
    private static function visitValue(mixed $value, array &$diagnostics): void
    {
        if ($value instanceof Node) {
            self::visit($value, $diagnostics);
            return;
        }

        if (is_array($value)) {
            foreach ($value as $child) {
                self::visitValue($child, $diagnostics);
            }
        }
    }

    #[Query]
    private static function loopName(Node $node): ?string
    {
        return match (true) {
            $node instanceof For_ => 'for',
            $node instanceof Foreach_ => 'foreach',
            $node instanceof While_ => 'while',
            default => null,
        };
    }

    #[Query]
    private static function hasAnonymousHeaderArray(Node $node): bool
    {
        if ($node instanceof Foreach_) {
            return $node->expr instanceof Array_;
        }

        if ($node instanceof While_) {
            return $node->cond instanceof Array_;
        }

        if ($node instanceof For_) {
            $headerExpressionLists = [$node->init, $node->cond, $node->loop];
            foreach ($headerExpressionLists as $expressions) {
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Inspecting each for-header expression list. @phpstan-ignore efqs.loopsShouldNotBeNested (Inspecting each for-header expression list.)
                foreach ($expressions as $expression) {
                    if ($expression instanceof Array_) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
