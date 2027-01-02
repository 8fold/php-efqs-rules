<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use Eightfold\EfqsContracts\SubclassRationale;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

/** @extends PHPStanRuleMust<FileNode> */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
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
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            return [];
        }

        $tokens = self::sourceTokens($source);
        $diagnostics = [];
        foreach ($tokens as $position => $token) {
            if (
                is_array($token) === false
                || ($token[0] !== T_IF && $token[0] !== T_ELSEIF)
            ) {
                continue;
            }

            $open = self::nextSignificant($tokens, $position + 1);
            if ($open === null || self::tokenText($tokens[$open]) !== '(') {
                continue;
            }

            [$close, $operators, $operands] = self::condition($tokens, $open);
            if (
                $close === null
                || count($operators) < 2
                || count($operands) < 3
            ) {
                continue;
            }

            $valid = self::isValidLayout($operators, $operands);
            if ($valid === false) {
                $diagnostic = new stdClass();
                $diagnostic->line = $token[2];
                $diagnostic->operand = trim($operands[0]['text']);
                $diagnostic->operator = $operators[0]['text'];
                $diagnostics[] = $diagnostic;
            }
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

    /**
     * @param list<array{0:int,1:string,2:int}> $tokens
     * @return array{int|null, list<array{line:int,text:string,left:int,right:int}>, list<array{line:int,text:string}>}
     */
    #[Query]
    private static function condition(array $tokens, int $open): array
    {
        $depth = 0;
        $close = null;
        $operators = [];
        $operands = [];
        $start = self::nextSignificant($tokens, $open + 1);
        if ($start === null) {
            return [null, [], []];
        }

        $last = $start;
        for ($position = $open + 1; isset($tokens[$position]); ++$position) {
            $text = self::tokenText($tokens[$position]);
            if ($text === '(') {
                ++$depth;
            } elseif ($text === ')') {
                if ($depth === 0) {
                    $close = $position;
                    break;
                }

                --$depth;
            }

            if ($depth !== 0 || self::logical($tokens[$position]) === null) {
                continue;
            }

            $operator = self::logical($tokens[$position]);
            $operands[] = self::operand($tokens, $last, $position - 1);
            $operators[] = [
                'line' => self::line($tokens[$position]),
                'text' => $operator,
                'left' => count($operands) - 1,
                'right' => count($operands),
            ];
            $last = $position + 1;
        }

        if ($close !== null) {
            $operands[] = self::operand($tokens, $last, $close - 1);
        }

        return [$close, $operators, $operands];
    }

    /**
     * @param list<array{0:int,1:string,2:int}> $tokens
     * @return array{line:int,text:string}
     */
    #[Query]
    private static function operand(array $tokens, int $start, int $end): array
    {
        $first = self::nextSignificant($tokens, $start) ?? $start;
        $last = $end;
        while ($last >= $first && self::isIgnorable($tokens[$last])) {
            --$last;
        }

        return [
            'line' => self::line($tokens[$first]),
            'text' => self::tokenText($tokens[$first]),
        ];
    }

    /**
     * @param list<array{line:int,text:string,left:int,right:int}> $operators
     * @param list<array{line:int,text:string}> $operands
     */
    #[Query]
    private static function isValidLayout(array $operators, array $operands): bool
    {
        foreach ($operators as $operator) {
            $left = $operands[$operator['left']];
            $right = $operands[$operator['right']];
            if ($operator['line'] <= $left['line'] || $right['line'] !== $operator['line']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{0:int,1:string,2:int}>
     */
    #[Query]
    private static function sourceTokens(string $source): array
    {
        $tokens = token_get_all($source);
        $line = 1;
        /** @var list<array{0:int,1:string,2:int}> $entries */
        $entries = [];
        foreach ($tokens as $token) {
            if (is_string($token)) {
                $entries[] = [0, $token, $line];
                continue;
            }

            $entries[] = $token;
            $line = $token[2] + substr_count($token[1], "\n");
        }

        return $entries;
    }

    /** @param list<array{0:int,1:string,2:int}> $tokens */
    #[Query]
    private static function nextSignificant(array $tokens, int $position): ?int
    {
        while (isset($tokens[$position]) && self::isIgnorable($tokens[$position])) {
            ++$position;
        }

        if (isset($tokens[$position])) {
            return $position;
        }

        return null;
    }

    /** @param array{0:int,1:string,2:int} $token */
    #[Query]
    private static function logical(array|string $token): ?string
    {
        $text = strtolower(self::tokenText($token));
        return match ($text) {
            '&&', '||', 'and', 'or' => $text,
            default => null,
        };
    }

    /** @param array{0:int,1:string,2:int} $token */
    #[Query]
    private static function tokenText(array|string $token): string
    {
        if (is_array($token)) {
            return $token[1];
        }

        return $token;
    }

    /** @param array{0:int,1:string,2:int} $token */
    #[Query]
    private static function line(array $token): int
    {
        return $token[2];
    }

    /** @param array{0:int,1:string,2:int} $token */
    #[Query]
    private static function isIgnorable(array|string $token): bool
    {
        return is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
    }
}
