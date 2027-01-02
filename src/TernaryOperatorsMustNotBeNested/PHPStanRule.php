<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr\Ternary;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Token;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * Detection is AST-based: every Ternary node participating in a containing
 * ternary span is reported, whether the nesting is in the condition or either
 * branch. The PHPCS sniff independently recovers the same token relationships.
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

        $ternaries = (new NodeFinder())->findInstanceOf($nodes, Ternary::class);
        $participating = [];
        foreach ($ternaries as $outer) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds ternaries, inner checks branches. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds ternaries, inner checks branches.)
            foreach ($ternaries as $inner) {
                if ($outer === $inner) {
                    continue;
                }

                if (
                    $outer->getStartTokenPos() <= $inner->getStartTokenPos()
                    && $outer->getEndTokenPos() >= $inner->getEndTokenPos()
                ) {
                    $participating[$outer->getStartTokenPos()] = $outer;
                    $participating[$inner->getStartTokenPos()] = $inner;
                }
            }
        }

        $diagnostics = [];
        foreach ($participating as $ternary) {
            $question = self::question($ternary, $tokens);
            $diagnostic = new stdClass();
            $diagnostic->offset = $question;
            $diagnostic->line = $tokens[$question]->line;
            $diagnostic->operator = ($ternary->if === null) ? '?:' : '?';
            $diagnostics[$question] = $diagnostic;
        }

        ksort($diagnostics);

        return array_values($diagnostics);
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
