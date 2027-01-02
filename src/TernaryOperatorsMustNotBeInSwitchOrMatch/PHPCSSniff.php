<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeInSwitchOrMatch;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInSwitchOrMatch\Message;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: each ternary is checked against the parenthesis
 * range belonging to a switch or match subject.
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
        $operator = self::operator($tokens, $stackPtr);

        if (self::inSelectionSubject($tokens, $stackPtr) === false) {
            return;
        }

        $diagnostic = new stdClass();
        $diagnostic->operator = $operator;

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );
    }

    /**
     * @param array<int, TokenArray> $tokens
     */
    #[Query]
    private static function inSelectionSubject(array $tokens, int $ternary): bool
    {
        foreach ($tokens as $token) {
            $code = $token['code'];
            if (
                in_array($code, [T_SWITCH, T_MATCH], true) === false
                || isset($token['parenthesis_opener']) === false
            ) {
                continue;
            }

            $open = $token['parenthesis_opener'];
            $close = $tokens[$open]['parenthesis_closer'] ?? null;
            if (is_int($close) === false) {
                continue;
            }

            if ($ternary > $open && $ternary < $close) {
                return true;
            }
        }

        return false;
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
