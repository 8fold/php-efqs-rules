<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: a ternary stack reports nesting in either branch,
 * while a bounded matching-parenthesis scan identifies a ternary nested in the
 * condition of a later ternary.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     parenthesis_opener?: int,
 *     parenthesis_closer?: int,
 * }
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_INLINE_THEN];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        /** @var array<int, TokenArray> $tokens */
        $tokens = $phpcsFile->getTokens();
        if (self::nestedOperators($tokens)[$stackPtr] ?? false) {
            $diagnostic = new stdClass();
            $diagnostic->operator = self::operator($tokens, $stackPtr);

            $phpcsFile->addError(Message::combined($diagnostic), $stackPtr, self::CODE);
        }
    }

    /**
     * @param array<int, TokenArray> $tokens
     * @return array<int, true>
     */
    private static function nestedOperators(array $tokens): array
    {
        $nested = [];
        /** @var list<int> $questions */
        $questions = [];
        foreach ($tokens as $position => $token) {
            if ($token['code'] === T_INLINE_THEN) {
                $questions[] = $position;
            }
        }

        foreach ($questions as $question) {
            foreach (self::containingParentheses($tokens, $question) as [$open, $close]) {
                $outer = self::nextQuestionAfter($tokens, $close + 1);
                if ($outer === null || self::hasConditionBoundary($tokens, $close + 1, $outer)) {
                    continue;
                }

                $nested[$question] = true;
                $nested[$outer] = true;
                break;
            }

            foreach ($questions as $priorQuestion) {
                if ($priorQuestion >= $question) {
                    continue;
                }

                foreach (self::containingParentheses($tokens, $question) as [$open]) {
                    if (
                        $open > $priorQuestion
                        && self::hasConditionBoundary(
                            $tokens,
                            $priorQuestion + 1,
                            $open,
                            true,
                        ) === false
                    ) {
                        $nested[$priorQuestion] = true;
                        $nested[$question] = true;
                        break 2;
                    }
                }
            }
        }

        return $nested;
    }

    /**
     * @param array<int, TokenArray> $tokens
     * @return list<array{0: int, 1: int}>
     */
    private static function containingParentheses(array $tokens, int $question): array
    {
        $result = [];
        foreach ($tokens as $position => $token) {
            if (
                $position >= $question
                || $token['code'] !== T_OPEN_PARENTHESIS
                || !isset($token['parenthesis_closer'])
                || $token['parenthesis_closer'] <= $question
            ) {
                continue;
            }

            $result[] = [$position, $token['parenthesis_closer']];
        }

        usort($result, static fn (array $left, array $right): int => $left[1] <=> $right[1]);

        return $result;
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    private static function nextQuestionAfter(array $tokens, int $position): ?int
    {
        while (isset($tokens[$position])) {
            if ($tokens[$position]['code'] === T_INLINE_THEN) {
                return $position;
            }
            ++$position;
        }

        return null;
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    private static function hasConditionBoundary(
        array $tokens,
        int $start,
        int $end,
        bool $allowElse = false,
    ): bool {
        for ($position = $start; $position < $end; ++$position) {
            $code = $tokens[$position]['code'];
            if (isset(Tokens::$emptyTokens[$code])) {
                continue;
            }

            if (
                in_array($code, [
                T_SEMICOLON,
                T_COMMA,
                T_DOUBLE_ARROW,
                T_OPEN_TAG,
                T_OPEN_TAG_WITH_ECHO,
                T_CLOSE_TAG,
                ], true)
            ) {
                return true;
            }

            if ($allowElse === false && $code === T_INLINE_ELSE) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    private static function operator(array $tokens, int $ternary): string
    {
        $next = $ternary + 1;
        while (isset($tokens[$next]) && isset(Tokens::$emptyTokens[$tokens[$next]['code']])) {
            ++$next;
        }

        return (($tokens[$next]['code'] ?? null) === T_INLINE_ELSE) ? '?:' : '?';
    }
}
