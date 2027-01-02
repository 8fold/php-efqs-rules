<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Message;

use LogicException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: operand extents and grouping are recovered from the
 * PHPCS token stream alone. The scan emulates PHP precedence — `&&` binds tighter
 * than `||`; `and`, `xor`, and `or` bind looser than assignment — so an operand's
 * top-level construct classifies as an opposite-polarity logical expression, an
 * instanceof expression, or other (not flagged).
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     orig_content?: string,
 *     parenthesis_closer?: int,
 *     bracket_opener?: int,
 *     bracket_closer?: int,
 * }
 */
final class PHPCSSniff implements Sniff
{
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Operators->value;
    }

    private const string CODE = 'Diagnostic';

    /**
     * Binding precedence for operators that can appear at an operand's top
     * level; smaller binds looser. Rank 0 delimiters always end an operand.
     *
     * @var array<int|string, int>
     */
    private const array PRECEDENCE = [
        T_OPEN_TAG => 0,
        T_OPEN_TAG_WITH_ECHO => 0,
        T_CLOSE_TAG => 0,
        T_SEMICOLON => 0,
        T_COMMA => 0,
        T_LOGICAL_OR => 1,
        T_LOGICAL_XOR => 2,
        T_LOGICAL_AND => 3,
        T_DOUBLE_ARROW => 4,
        T_EQUAL => 4,
        T_PLUS_EQUAL => 4,
        T_MINUS_EQUAL => 4,
        T_MUL_EQUAL => 4,
        T_DIV_EQUAL => 4,
        T_CONCAT_EQUAL => 4,
        T_MOD_EQUAL => 4,
        T_AND_EQUAL => 4,
        T_OR_EQUAL => 4,
        T_XOR_EQUAL => 4,
        T_SL_EQUAL => 4,
        T_SR_EQUAL => 4,
        T_POW_EQUAL => 4,
        T_COALESCE_EQUAL => 4,
        T_INLINE_THEN => 5,
        T_INLINE_ELSE => 5,
        T_COALESCE => 6,
        T_BOOLEAN_OR => 7,
        T_BOOLEAN_AND => 8,
        T_BITWISE_OR => 9,
        T_BITWISE_XOR => 10,
        T_BITWISE_AND => 11,
        T_IS_EQUAL => 12,
        T_IS_NOT_EQUAL => 12,
        T_IS_IDENTICAL => 12,
        T_IS_NOT_IDENTICAL => 12,
        T_SPACESHIP => 12,
        T_LESS_THAN => 13,
        T_IS_SMALLER_OR_EQUAL => 13,
        T_GREATER_THAN => 13,
        T_IS_GREATER_OR_EQUAL => 13,
        T_SL => 14,
        T_SR => 14,
        T_PLUS => 15,
        T_MINUS => 15,
        T_STRING_CONCAT => 15,
        T_MULTIPLY => 16,
        T_DIVIDE => 16,
        T_MODULUS => 16,
        T_INSTANCEOF => 17,
        T_POW => 18,
    ];

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<TokenArray> $tokens */
        $tokens = $phpcsFile->getTokens();

        $enclosing = strtolower($tokens[$stackPtr]['content']);

        $directions = [-1, 1];
        foreach ($directions as $direction) {
            $span = self::operand($tokens, $stackPtr, $direction);
            if ($span === null) {
                throw new LogicException('A logical operand could not be located in the PHPCS token stream.');
            }

            [$start, $end] = $span;

            $operator = self::operator($tokens, $start, $end);
            if (
                $operator === null
                || (
                    $operator !== 'instanceof'
                    && self::isConjunction($operator) === self::isConjunction($enclosing)
                )
                || self::isGrouped($tokens, $start, $end)
            ) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->operand = self::excerpt($tokens, $start, $end);
            $diagnostic->operator = $operator;
            $diagnostic->enclosing = $enclosing;

            $phpcsFile->addError(
                Message::combined($diagnostic),
                $start,
                self::CODE,
            );
        }

        return $stackPtr;
    }

    /**
     * The operand's trimmed extent: from the operator, outward until an
     * operator that would bind the operand away — scanning right, anything
     * binding as loose as the operator; scanning left, anything looser, so
     * same-precedence chains stay left-associative. Null when no significant
     * token remains, which only invalid syntax produces.
     *
     * @param list<TokenArray> $tokens
     * @return array{int, int}|null
     */
    #[Query]
    private static function operand(array $tokens, int $operator, int $direction): ?array
    {
        $precedence = self::PRECEDENCE[$tokens[$operator]['code']];
        $depth = 0;
        $position = $operator;
        $start = null;
        $end = null;

        while (true) {
            $position += $direction;
            if (isset($tokens[$position]) === false) {
                break;
            }

            $token = $tokens[$position];

            // Scanning out, the far bracket of a nested pair is met first;
            // falling past the operator's own depth means the enclosing
            // context (a condition, call, or block) closed around it.
            if ($direction > 0) {
                if (self::opens($token, $position)) {
                    ++$depth;
                } elseif (self::closes($token, $position)) {
                    --$depth;
                    if ($depth < 0) {
                        break;
                    }
                }
            } else {
                if (self::closes($token, $position)) {
                    ++$depth;
                } elseif (self::opens($token, $position)) {
                    --$depth;
                    if ($depth < 0) {
                        break;
                    }
                }
            }

            if ($depth === 0) {
                $rank = self::PRECEDENCE[$token['code']] ?? null;
                if ($rank !== null) {
                    $bindsAway = ($direction > 0) ? $rank <= $precedence : $rank < $precedence;
                    if ($bindsAway) {
                        break;
                    }
                }
            }

            if (in_array($token['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($direction > 0) {
                $start ??= $position;
                $end = $position;
            } else {
                $end ??= $position;
                $start = $position;
            }
        }

        if ($start === null || $end === null) {
            return null;
        }

        return [$start, $end];
    }

    /**
     * The spelling of the operand's top-level operator — the loosest-binding
     * operator at the operand's own nesting level — or null when the operand
     * is not a logical or instanceof expression.
     *
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function operator(array $tokens, int $start, int $end): ?string
    {
        $depth = 0;
        $root = null;
        $loosest = PHP_INT_MAX;

        for ($position = $start; $position <= $end; ++$position) {
            $token = $tokens[$position];
            if (self::opens($token, $position)) {
                ++$depth;
                continue;
            }

            if (self::closes($token, $position)) {
                --$depth;
                continue;
            }

            $rank = ($depth === 0) ? (self::PRECEDENCE[$token['code']] ?? null) : null;
            if (
                $rank !== null
                && $rank > 0
                && $rank < $loosest
            ) {
                $loosest = $rank;
                $root = $token['code'];
            }
        }

        return match ($root) {
            T_BOOLEAN_AND => '&&',
            T_BOOLEAN_OR => '||',
            T_LOGICAL_AND => 'and',
            T_LOGICAL_OR => 'or',
            T_INSTANCEOF => 'instanceof',
            default => null,
        };
    }

    #[Query]
    private static function isConjunction(string $operator): bool
    {
        return $operator === '&&' || $operator === 'and';
    }

    /**
     * Parentheses around the enclosing expression do not group the operand;
     * only a pair wrapping exactly the operand counts.
     *
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function isGrouped(array $tokens, int $start, int $end): bool
    {
        return $tokens[$start]['code'] === T_OPEN_PARENTHESIS
            && ($tokens[$start]['parenthesis_closer'] ?? null) === $end;
    }

    /**
     * Quotes the operand with ignorable runs collapsed to single spaces, from
     * the original content so literal tabs survive tab-width expansion.
     *
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function excerpt(array $tokens, int $start, int $end): string
    {
        $text = '';
        $space = false;

        for ($position = $start; $position <= $end; ++$position) {
            $token = $tokens[$position];
            if (in_array($token['code'], Tokens::$emptyTokens, true)) {
                $space = true;
                continue;
            }

            if ($space && $text !== '') {
                $text .= ' ';
            }

            $text .= $token['orig_content'] ?? $token['content'];
            $space = false;
        }

        return $text;
    }

    /** @param TokenArray $token */
    #[Query]
    private static function opens(array $token, int $position): bool
    {
        return $token['code'] === T_OPEN_PARENTHESIS
            || ($token['bracket_opener'] ?? null) === $position;
    }

    /** @param TokenArray $token */
    #[Query]
    private static function closes(array $token, int $position): bool
    {
        return $token['code'] === T_CLOSE_PARENTHESIS
            || ($token['bracket_closer'] ?? null) === $position;
    }
}
