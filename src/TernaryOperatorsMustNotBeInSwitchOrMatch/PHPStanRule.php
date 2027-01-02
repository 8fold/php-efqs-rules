<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeInSwitchOrMatch;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInSwitchOrMatch\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Token;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * Detection is AST-based: ternaries are collected from each switch or match
 * subject, including ternaries nested within another subject ternary. The
 * PHPCS sniff independently recovers the same boundary from tokens.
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
        foreach ($finder->find($nodes, self::isSelection(...)) as $selection) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds switch/match, inner checks arms. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds switch/match, inner checks arms.)
            foreach ($finder->findInstanceOf(self::subject($selection), Ternary::class) as $ternary) {
                $question = self::question($ternary, $tokens);
                $diagnostic = new stdClass();
                $diagnostic->offset = $question;
                $diagnostic->line = $tokens[$question]->line;
                $diagnostic->operator = ($ternary->if === null) ? '?:' : '?';
                $found[$question] = $diagnostic;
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
    private static function isSelection(Node $node): bool
    {
        return ($node instanceof Switch_) || ($node instanceof Match_);
    }

    #[Query]
    private static function subject(Node $selection): Expr
    {
        if (($selection instanceof Switch_) || ($selection instanceof Match_)) {
            return $selection->cond;
        }

        throw new LogicException('Selection node must be a switch or match.');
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
