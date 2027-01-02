<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\PHPStanRuleShould;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\While_;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;

/**
 * Detection is AST-based: literal loops are reported when their nearest
 * callable boundary is a non-generator closure.
 *
 * @extends PHPStanRuleShould<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleShould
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
            self::visit($topLevelNode, false, false, $source, $diagnostics);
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
    private static function visit(
        Node $node,
        bool $insideClosure,
        bool $generator,
        string $source,
        array &$diagnostics,
    ): void {
        if ($node instanceof Closure) {
            $insideClosure = true;
            $generator = self::containsYield($node);
        } elseif (self::isCallable($node)) {
            $insideClosure = false;
            $generator = false;
        }

        $loop = self::loopName($node);
        if (
            ($loop !== null)
            && $insideClosure
            && ($generator === false)
        ) {
            $diagnostics[] = self::diagnostic($node, $loop, $source);
        }

        foreach ($node->getSubNodeNames() as $name) {
            self::visitValue($node->{$name}, $insideClosure, $generator, $source, $diagnostics);
        }
    }

    /**
     * @param mixed $value
     * @param array<int, stdClass> $diagnostics
     */
    #[Command]
    private static function visitValue(
        mixed $value,
        bool $insideClosure,
        bool $generator,
        string $source,
        array &$diagnostics,
    ): void {
        if ($value instanceof Node) {
            self::visit($value, $insideClosure, $generator, $source, $diagnostics);
            return;
        }

        if (is_array($value)) {
            foreach ($value as $child) {
                self::visitValue($child, $insideClosure, $generator, $source, $diagnostics);
            }
        }
    }

    #[Query]
    private static function isCallable(Node $node): bool
    {
        return ($node instanceof ArrowFunction)
            || ($node instanceof ClassMethod)
            || ($node instanceof Closure)
            || ($node instanceof Function_);
    }

    #[Query]
    private static function containsYield(Node $node, bool $root = true): bool
    {
        if (($root === false) && self::isCallable($node)) {
            return false;
        }

        if (($node instanceof Yield_) || ($node instanceof YieldFrom)) {
            return true;
        }

        foreach ($node->getSubNodeNames() as $name) {
            $value = $node->{$name};
            if (($value instanceof Node) && self::containsYield($value, false)) {
                return true;
            }

            if (is_array($value)) {
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST traversal over callable children. @phpstan-ignore efqs.loopsShouldNotBeNested (AST traversal over callable children.)
                foreach ($value as $child) {
                    if (
                        ($child instanceof Node)
                        && self::containsYield($child, false)
                    ) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    #[Query]
    private static function loopName(Node $node): ?string
    {
        return match (true) {
            $node instanceof Do_ => 'do',
            $node instanceof For_ => 'for',
            $node instanceof Foreach_ => 'foreach',
            $node instanceof While_ => 'while',
            default => null,
        };
    }

    #[Query]
    private static function diagnostic(Node $node, string $loop, string $source): stdClass
    {
        $offset = $node->getStartFilePos();
        $newline = strrpos(substr($source, 0, max(0, $offset)), "\n");

        $diagnostic = new stdClass();
        $diagnostic->offset = $offset;
        $diagnostic->line = $node->getStartLine();
        $diagnostic->column = ($newline === false) ? $offset + 1 : $offset - $newline;
        $diagnostic->loop = $loop;

        return $diagnostic;
    }
}
