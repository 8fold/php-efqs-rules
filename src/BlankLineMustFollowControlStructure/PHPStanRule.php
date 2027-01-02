<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\Node\Stmt\While_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;

/**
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

    /** @return list<stdClass> */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        if ($node instanceof FileNode === false) {
            return [];
        }

        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $lines = preg_split('/\R/', $source);
        if ($lines === false) {
            throw new RuntimeException('Unable to split PHP source into lines.');
        }

        $diagnostics = [];
        self::inspectStatements($node->getNodes(), $lines, $diagnostics);
        usort(
            $diagnostics,
            static fn (stdClass $left, stdClass $right): int => $left->line <=> $right->line,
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
     * @param array<int|string, mixed> $statements
     * @param list<string> $lines
     * @param list<stdClass> $diagnostics
     */
    #[Command]
    private static function inspectStatements(array $statements, array $lines, array &$diagnostics): void
    {
        $nodes = [];
        foreach ($statements as $statement) {
            if (($statement instanceof Node) && ($statement instanceof Nop === false)) {
                $nodes[] = $statement;
            }
        }

        foreach ($nodes as $index => $statement) {
            $structure = self::structureName($statement);
            $next = $nodes[$index + 1] ?? null;
            if (($structure !== null) && ($next !== null)) {
                self::inspectBoundary($statement, $next, $structure, $lines, $diagnostics);
            }

            self::inspectNode($statement, $lines, $diagnostics);
        }
    }

    /**
     * @param list<string> $lines
     * @param list<stdClass> $diagnostics
     */
    #[Command]
    private static function inspectNode(Node $node, array $lines, array &$diagnostics): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            $child = $node->{$name};
            if ($child instanceof Node) {
                self::inspectNode($child, $lines, $diagnostics);
                continue;
            }

            if (is_array($child)) {
                self::inspectStatements($child, $lines, $diagnostics);
            }
        }
    }

    /**
     * @param list<string> $lines
     * @param list<stdClass> $diagnostics
     */
    #[Command]
    private static function inspectBoundary(
        Node $statement,
        Node $next,
        string $structure,
        array $lines,
        array &$diagnostics,
    ): void {
        $endLine = $statement->getEndLine();
        $followingLine = $lines[$endLine] ?? '';
        $startsWithoutSeparation = $next->getStartLine() <= ($endLine + 1);
        if ((trim($followingLine) === '') && ($startsWithoutSeparation === false)) {
            return;
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $statement->getStartLine();
        $diagnostic->structure = $structure;
        $diagnostics[] = $diagnostic;
    }

    #[Query]
    private static function structureName(Node $node): ?string
    {
        return match (true) {
            $node instanceof If_ => 'if',
            $node instanceof Foreach_ => 'foreach',
            $node instanceof For_ => 'for',
            $node instanceof While_ => 'while',
            $node instanceof Do_ => 'do',
            $node instanceof Switch_ => 'switch',
            $node instanceof TryCatch => 'try',
            default => null,
        };
    }
}
