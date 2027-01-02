<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustBeDeclaredOnOneLine;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsMustBeDeclaredOnOneLine\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;

/**
 * Detection is AST-based: each supported loop node is reported when its
 * opening and closing header parentheses are on different source lines.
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
        $tokens = self::tokens($source);
        $diagnostics = [];

        foreach ($nodes as $topLevelNode) {
            self::visit($topLevelNode, $tokens, $diagnostics);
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
     * @param list<stdClass> $tokens
     * @param array<int, stdClass> $diagnostics
     */
    #[Command]
    private static function visit(Node $node, array $tokens, array &$diagnostics): void
    {
        $loop = self::loopName($node);
        if ($loop !== null) {
            $header = self::headerSpan($node, $tokens);
            if ($header !== null && $header->openLine !== $header->closeLine) {
                $diagnostic = new stdClass();
                $diagnostic->offset = $node->getStartFilePos();
                $diagnostic->line = $node->getStartLine();
                $diagnostic->loop = $loop;
                $diagnostics[] = $diagnostic;
            }
        }

        foreach ($node->getSubNodeNames() as $name) {
            self::visitValue($node->{$name}, $tokens, $diagnostics);
        }
    }

    /**
     * @param mixed $value
     * @param list<stdClass> $tokens
     * @param array<int, stdClass> $diagnostics
     */
    #[Command]
    private static function visitValue(mixed $value, array $tokens, array &$diagnostics): void
    {
        if ($value instanceof Node) {
            self::visit($value, $tokens, $diagnostics);
            return;
        }

        if (is_array($value)) {
            foreach ($value as $child) {
                self::visitValue($child, $tokens, $diagnostics);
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

    /**
     * @param list<stdClass> $tokens
     */
    #[Query]
    private static function headerSpan(Node $node, array $tokens): ?stdClass
    {
        $start = $node->getStartFilePos();
        $loopToken = null;
        foreach ($tokens as $position => $token) {
            if (
                $token->offset === $start
                && in_array($token->code, [T_FOR, T_FOREACH, T_WHILE], true)
            ) {
                $loopToken = $position;
                break;
            }
        }

        if ($loopToken === null) {
            return null;
        }

        $open = null;
        for ($position = $loopToken + 1, $count = count($tokens); $position < $count; ++$position) {
            if (($tokens[$position]->content ?? null) === '(') {
                $open = $position;
                break;
            }
        }

        if ($open === null) {
            return null;
        }

        $depth = 0;
        foreach (array_slice($tokens, $open) as $token) {
            if ($token->content === '(') {
                ++$depth;
            } elseif ($token->content === ')') {
                --$depth;
                if ($depth === 0) {
                    $span = new stdClass();
                    $span->openLine = $tokens[$open]->line;
                    $span->closeLine = $token->line;

                    return $span;
                }
            }
        }

        return null;
    }

    /**
     * @return list<stdClass>
     */
    #[Query]
    private static function tokens(string $source): array
    {
        $tokens = [];
        $offset = 0;
        $line = 1;
        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                $content = $token[1];
                $code = $token[0];
                $tokenLine = $token[2];
            } else {
                $content = $token;
                $code = $token;
                $tokenLine = $line;
            }

            $entry = new stdClass();
            $entry->code = $code;
            $entry->content = $content;
            $entry->line = $tokenLine;
            $entry->offset = $offset;
            $tokens[] = $entry;
            $offset += strlen($content);
            $line += substr_count($content, "\n");
        }

        return $tokens;
    }
}
