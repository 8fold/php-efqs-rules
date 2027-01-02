<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested\Message;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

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
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Operators->value;
    }

    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_INLINE_THEN];
    }

    #[Command]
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
    #[Query]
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
            $depth = 1;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Tokens: inner for walks forward from ternary to else. @phpstan-ignore efqs.loopsShouldNotBeNested (Tokens: inner for walks forward from ternary to else.)
            for ($position = $question + 1; isset($tokens[$position]); ++$position) {
                $code = $tokens[$position]['code'];
                if ($code === T_INLINE_THEN) {
                    $nested[$question] = true;
                    $nested[$position] = true;
                    ++$depth;
                    continue;
                }

                if ($code === T_INLINE_ELSE) {
                    --$depth;
                    if ($depth === 0) {
                        // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Tokens: inner foreach expands branch @phpstan-ignore efqs.loopsShouldNotBeNested (Tokens: inner foreach expands branch)
                        foreach (self::questionsInBranch($tokens, $position + 1) as $inner) {
                            $nested[$question] = true;
                            $nested[$inner] = true;
                        }

                        break;
                    }
                }
            }

            $previous = $question - 1;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Tokens: inner for walks backward to paren opener. @phpstan-ignore efqs.loopsShouldNotBeNested (Tokens: inner for walks backward to paren opener.)
            while ($previous >= 0 && isset(Tokens::$emptyTokens[$tokens[$previous]['code']])) {
                --$previous;
            }

            if (
                ($tokens[$previous]['code'] ?? null) === T_CLOSE_PARENTHESIS
                && isset($tokens[$previous]['parenthesis_opener'])
            ) {
                $open = $tokens[$previous]['parenthesis_opener'];
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Tokens: inner for scans prefix for nested ternaries. @phpstan-ignore efqs.loopsShouldNotBeNested (Tokens: inner for scans prefix for nested ternaries.)
                for ($position = $open + 1; $position < $previous; ++$position) {
                    if ($tokens[$position]['code'] === T_INLINE_THEN) {
                        $nested[$question] = true;
                        $nested[$position] = true;
                    }
                }
            }

            if (self::isShorthand($tokens, $question)) {
                // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Tokens: inner foreach expands shorthand questions. @phpstan-ignore efqs.loopsShouldNotBeNested (Tokens: inner foreach expands shorthand questions.)
                foreach (self::questionsInShorthandValue($tokens, $question) as $inner) {
                    $nested[$question] = true;
                    $nested[$inner] = true;
                }
            }
        }

        return $nested;
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    #[Query]
    private static function isShorthand(array $tokens, int $question): bool
    {
        $position = $question + 1;
        while (isset($tokens[$position]) && isset(Tokens::$emptyTokens[$tokens[$position]['code']])) {
            ++$position;
        }

        return ($tokens[$position]['code'] ?? null) === T_INLINE_ELSE;
    }

    /**
     * @param array<int, TokenArray> $tokens
     * @return list<int>
     */
    #[Query]
    private static function questionsInShorthandValue(array $tokens, int $question): array
    {
        $position = $question + 1;
        while (isset($tokens[$position]) && $tokens[$position]['code'] !== T_INLINE_ELSE) {
            ++$position;
        }

        ++$position;

        $depth = 0;
        $questions = [];
        while (isset($tokens[$position])) {
            $code = $tokens[$position]['code'];
            if (
                in_array($code, [
                T_OPEN_PARENTHESIS,
                T_OPEN_SQUARE_BRACKET,
                T_OPEN_CURLY_BRACKET,
                ], true)
            ) {
                ++$depth;
            } elseif (
                in_array($code, [
                T_CLOSE_PARENTHESIS,
                T_CLOSE_SQUARE_BRACKET,
                T_CLOSE_CURLY_BRACKET,
                ], true)
            ) {
                if ($depth === 0) {
                    break;
                }

                --$depth;
            } elseif (
                $depth === 0
                && in_array($code, [T_SEMICOLON, T_COMMA], true)
            ) {
                break;
            } elseif ($code === T_INLINE_THEN) {
                $questions[] = $position;
            }

            ++$position;
        }

        return $questions;
    }

    /**
     * @param array<int, TokenArray> $tokens
     * @return list<int>
     */
    #[Query]
    private static function questionsInBranch(array $tokens, int $position): array
    {
        $depth = 0;
        $questions = [];

        while (isset($tokens[$position])) {
            $code = $tokens[$position]['code'];
            if (
                in_array($code, [
                T_OPEN_PARENTHESIS,
                T_OPEN_SQUARE_BRACKET,
                T_OPEN_CURLY_BRACKET,
                ], true)
            ) {
                ++$depth;
            } elseif (
                in_array($code, [
                T_CLOSE_PARENTHESIS,
                T_CLOSE_SQUARE_BRACKET,
                T_CLOSE_CURLY_BRACKET,
                ], true)
            ) {
                if ($depth === 0) {
                    break;
                }

                --$depth;
            } elseif (
                $depth === 0
                && in_array($code, [T_SEMICOLON, T_COMMA], true)
            ) {
                break;
            } elseif ($code === T_INLINE_THEN) {
                $questions[] = $position;
            }

            ++$position;
        }

        return $questions;
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    #[Query]
    private static function operator(array $tokens, int $ternary): string
    {
        $next = $ternary + 1;
        while (isset($tokens[$next]) && isset(Tokens::$emptyTokens[$tokens[$next]['code']])) {
            ++$next;
        }

        return (($tokens[$next]['code'] ?? null) === T_INLINE_ELSE) ? '?:' : '?';
    }
}
