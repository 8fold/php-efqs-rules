<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Token;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * Detection is AST-based: ternaries are collected from the condition expression
 * of each if-like statement, including ternaries nested in a ternary condition.
 * The PHPCS sniff independently recovers the same boundary from tokens.
 *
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

        $found = [];
        $finder = new NodeFinder();
        foreach ($finder->find($nodes, self::isConditional(...)) as $conditional) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds conditionals, inner walks conditions @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds conditionals, inner walks conditions)
            foreach (self::conditions($conditional) as $condition) {
                if ($condition === null) {
                    continue;
                }

                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: inner loop over ternary nodes per condition. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: inner loop over ternary nodes per condition.)
                foreach ($finder->findInstanceOf($condition, Ternary::class) as $ternary) {
                    $question = self::question($ternary, $tokens);
                    $diagnostic = new stdClass();
                    $diagnostic->offset = $question;
                    $diagnostic->line = $tokens[$question]->line;
                    $diagnostic->operator = ($ternary->if === null) ? '?:' : '?';
                    $found[$question] = $diagnostic;
                }
            }
        }

        ksort($found);

        return array_values($found);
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
    private static function isConditional(Node $node): bool
    {
        return ($node instanceof If_)
            || ($node instanceof ElseIf_)
            || ($node instanceof While_)
            || ($node instanceof Do_)
            || ($node instanceof For_);
    }

    /** @return list<Expr|null> */
    #[Query]
    private static function conditions(Node $conditional): array
    {
        if (
            ($conditional instanceof If_)
            || ($conditional instanceof ElseIf_)
            || ($conditional instanceof While_)
            || ($conditional instanceof Do_)
        ) {
            return [$conditional->cond];
        }

        if ($conditional instanceof For_) {
            return array_values($conditional->cond);
        }

        return [];
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function question(Ternary $ternary, array $tokens): int
    {
        $position = $ternary->cond->getEndTokenPos() + 1;
        while (isset($tokens[$position])) {
            if ($tokens[$position]->text === '?') {
                return $position;
            }

            ++$position;
        }

        throw new LogicException('A ternary condition was not followed by a question mark.');
    }
}
