<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses\Message;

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
 * Detection is AST-based: each Ternary node's condition is grouped only when a
 * parenthesis pair closes immediately around the condition's own token span, so
 * parentheses around the whole ternary do not count. A deliberately separate
 * implementation from the PHPCS sniff; `Diagnostics.php` holds them in agreement.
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

        $parentheses = self::parentheses($tokens);
        $found = [];

        foreach ((new NodeFinder())->findInstanceOf($nodes, Ternary::class) as $ternary) {
            $before = self::previous($tokens, $ternary->cond->getStartTokenPos());
            $after = self::next($tokens, $ternary->cond->getEndTokenPos());

            if (($parentheses[$before] ?? null) === $after) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->line = $tokens[$after]->line;
            $diagnostic->operator = ($ternary->if === null) ? '?:' : '?';
            $found[$after] = $diagnostic;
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

    /** @param list<Token> $tokens */
    #[Query]
    private static function previous(array $tokens, int $position): int
    {
        $position--;
        while ($position >= 0 && $tokens[$position]->isIgnorable()) {
            --$position;
        }

        return $position;
    }

    /** @param list<Token> $tokens */
    #[Query]
    private static function next(array $tokens, int $position): int
    {
        $position++;
        while (isset($tokens[$position]) && $tokens[$position]->isIgnorable()) {
            ++$position;
        }

        return $position;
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
}
