<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses\Message;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: from each ternary `?`, the scan walks backward over
 * the condition until it reaches a token that binds looser than the ternary
 * (assignment, `return`, `and`/`or`/`xor`, an unmatched opener, a separator).
 * The condition is grouped only when one parenthesis pair spans all of it.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     parenthesis_opener?: int,
 *     parenthesis_closer?: int,
 *     bracket_opener?: int,
 *     scope_opener?: int,
 *     scope_condition?: int,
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

        $end = $phpcsFile->findPrevious(Tokens::$emptyTokens, $stackPtr - 1, null, true);
        if ($end === false) {
            return;
        }

        $start = self::conditionStart($tokens, $end);
        if (
            $tokens[$start]['code'] === T_OPEN_PARENTHESIS
            && ($tokens[$start]['parenthesis_closer'] ?? null) === $end
        ) {
            return;
        }

        $next = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, null, true);

        $diagnostic = new stdClass();
        $diagnostic->operator = ($next !== false && $tokens[$next]['code'] === T_INLINE_ELSE) ? '?:' : '?';

        $phpcsFile->addError(Message::combined($diagnostic), $stackPtr, self::CODE);
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    #[Query]
    private static function conditionStart(array $tokens, int $end): int
    {
        $start = $end;
        $pointer = $end;
        while ($pointer >= 0) {
            $token = $tokens[$pointer];
            $code = $token['code'];

            if (isset(Tokens::$emptyTokens[$code])) {
                $pointer--;
                continue;
            }

            if ($code === T_CLOSE_PARENTHESIS && isset($token['parenthesis_opener'])) {
                $start = $token['parenthesis_opener'];
                $pointer = $start - 1;
                continue;
            }

            if ($code === T_CLOSE_SQUARE_BRACKET && isset($token['bracket_opener'])) {
                $start = $token['bracket_opener'];
                $pointer = $start - 1;
                continue;
            }

            if ($code === T_CLOSE_CURLY_BRACKET && self::isExpressionBody($tokens, $token)) {
                $start = $token['scope_opener'] ?? $pointer;
                $pointer = $start - 1;
                continue;
            }

            if (self::isBoundary($code)) {
                return $start;
            }

            $start = $pointer;
            $pointer--;
        }

        return $start;
    }

    /**
     * @param array<int, TokenArray> $tokens
     * @param TokenArray $token
     */
    #[Query]
    private static function isExpressionBody(array $tokens, array $token): bool
    {
        if (isset($token['scope_condition']) === false) {
            return false;
        }

        return in_array(
            $tokens[$token['scope_condition']]['code'],
            [T_MATCH, T_CLOSURE, T_ANON_CLASS],
            true,
        );
    }

    #[Query]
    private static function isBoundary(int|string $code): bool
    {
        if (isset(Tokens::$assignmentTokens[$code])) {
            return true;
        }

        return in_array($code, [
            T_OPEN_PARENTHESIS,
            T_OPEN_SQUARE_BRACKET,
            T_OPEN_SHORT_ARRAY,
            T_OPEN_CURLY_BRACKET,
            T_CLOSE_CURLY_BRACKET,
            T_SEMICOLON,
            T_COMMA,
            T_COLON,
            T_INLINE_ELSE,
            T_INLINE_THEN,
            T_DOUBLE_ARROW,
            T_FN_ARROW,
            T_RETURN,
            T_ECHO,
            T_PRINT,
            T_THROW,
            T_YIELD,
            T_YIELD_FROM,
            T_LOGICAL_AND,
            T_LOGICAL_OR,
            T_LOGICAL_XOR,
            T_OPEN_TAG,
            T_OPEN_TAG_WITH_ECHO,
            T_CLOSE_TAG,
            T_INLINE_HTML,
        ], true);
    }
}
