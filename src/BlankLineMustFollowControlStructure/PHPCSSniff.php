<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\BlankLineMustFollowControlStructure\Message;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * @phpstan-type Token array{
 *     code: int|string,
 *     content: string,
 *     line: int,
 *     column: int,
 *     scope_opener?: int,
 *     scope_closer?: int,
 *     parenthesis_opener?: int,
 *     parenthesis_closer?: int
 * }
 */
final class PHPCSSniff implements Sniff
{
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::ControlStructures->value;
    }

    private const string CODE = 'Diagnostic';

    /** @var array<int, array<int, stdClass>> */
    private array $diagnostics = [];

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_IF, T_FOREACH, T_FOR, T_WHILE, T_DO, T_SWITCH, T_TRY];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $fileId = spl_object_id($phpcsFile);
        if (isset($this->diagnostics[$fileId]) === false) {
            /** @var list<array{code: int|string, content: string, line: int, column: int}> $tokens */
            $tokens = $phpcsFile->getTokens();
            $this->diagnostics[$fileId] = self::findDiagnostics($tokens);
        }

        $diagnostic = $this->diagnostics[$fileId][$stackPtr] ?? null;
        if ($diagnostic !== null) {
            $phpcsFile->addError(Message::combined($diagnostic), $stackPtr, self::CODE);
        }

        return $stackPtr;
    }

    /**
     * @param list<Token> $tokens
     * @return array<int, stdClass>
     */
    #[Query]
    private static function findDiagnostics(array $tokens): array
    {
        $diagnostics = [];
        $doWhileTails = [];
        foreach ($tokens as $position => $token) {
            $code = $token['code'];
            if (
                (in_array($code, [T_IF, T_FOREACH, T_FOR, T_WHILE, T_DO, T_SWITCH, T_TRY], true) === false)
                || isset($doWhileTails[$position])
            ) {
                continue;
            }

            $doTail = null;
            $end = self::structureEnd($tokens, $position, $doTail);
            if ($doTail !== null) {
                $doWhileTails[$doTail] = true;
            }

            if ($end === null) {
                continue;
            }

            $next = self::nextMeaningful($tokens, $end + 1);
            if (($next === null) || ($tokens[$next]['code'] === T_CLOSE_CURLY_BRACKET)) {
                continue;
            }

            if (self::requiresBlankLine($tokens, $end, $next)) {
                $diagnostic = new stdClass();
                $diagnostic->line = $token['line'];
                $diagnostic->column = $token['column'];
                $diagnostic->structure = self::structureName($code);
                $diagnostics[$position] = $diagnostic;
            }
        }

        ksort($diagnostics);

        return $diagnostics;
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function structureEnd(array $tokens, int $position, ?int &$doTail): ?int
    {
        $doTail = null;
        $end = self::bodyEnd($tokens, $position);
        if ($end === null) {
            return null;
        }

        $continuations = [];
        if ($tokens[$position]['code'] === T_IF) {
            $continuations = [T_ELSEIF, T_ELSE];
        } elseif ($tokens[$position]['code'] === T_TRY) {
            $continuations = [T_CATCH, T_FINALLY];
        }

        if ($continuations !== []) {
            $end = self::continuedEnd($tokens, $end, $continuations);
        }

        if ($tokens[$position]['code'] === T_DO) {
            $tail = self::nextMeaningful($tokens, $end + 1);
            if (($tail !== null) && ($tokens[$tail]['code'] === T_WHILE)) {
                $doTail = $tail;
                $tailEnd = self::statementEnd($tokens, $tail + 1);
                if ($tailEnd !== null) {
                    return $tailEnd;
                }
            }
        }

        return $end;
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function bodyEnd(array $tokens, int $position): ?int
    {
        $scopeCloser = $tokens[$position]['scope_closer'] ?? null;
        if (is_int($scopeCloser)) {
            return $scopeCloser;
        }

        $start = $position + 1;
        $parenthesisCloser = $tokens[$position]['parenthesis_closer'] ?? null;
        if (is_int($parenthesisCloser)) {
            $start = $parenthesisCloser + 1;
        }

        $body = self::nextMeaningful($tokens, $start);
        if ($body === null) {
            return null;
        }

        if (self::isControlStructure($tokens[$body]['code'])) {
            $ignoredTail = null;
            return self::structureEnd($tokens, $body, $ignoredTail);
        }

        return self::statementEnd($tokens, $body);
    }

    /**
     * @param list<Token> $tokens
     * @param list<int|string> $continuations
     */
    #[Query]
    private static function continuedEnd(array $tokens, int $end, array $continuations): int
    {
        $next = self::nextMeaningful($tokens, $end + 1);
        while (($next !== null) && in_array($tokens[$next]['code'], $continuations, true)) {
            $continuationEnd = self::bodyEnd($tokens, $next);
            if ($continuationEnd === null) {
                return $end;
            }

            $end = $continuationEnd;
            $next = self::nextMeaningful($tokens, $end + 1);
        }

        return $end;
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function statementEnd(array $tokens, int $position): ?int
    {
        $count = count($tokens);
        for ($cursor = $position; $cursor < $count; ++$cursor) {
            if ($tokens[$cursor]['code'] === T_SEMICOLON) {
                return $cursor;
            }

            $scopeCloser = $tokens[$cursor]['scope_closer'] ?? null;
            if (is_int($scopeCloser) && ($scopeCloser > $cursor)) {
                $cursor = $scopeCloser;
                continue;
            }

            $parenthesisCloser = $tokens[$cursor]['parenthesis_closer'] ?? null;
            if (is_int($parenthesisCloser) && ($parenthesisCloser > $cursor)) {
                $cursor = $parenthesisCloser;
            }
        }

        return null;
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function requiresBlankLine(array $tokens, int $end, int $next): bool
    {
        $endLine = $tokens[$end]['line'];
        if ($tokens[$next]['line'] <= ($endLine + 1)) {
            return true;
        }

        return self::lineHasContent($tokens, $endLine + 1);
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function lineHasContent(array $tokens, int $line): bool
    {
        foreach ($tokens as $candidate) {
            if ($candidate['line'] !== $line) {
                continue;
            }

            if ($candidate['code'] !== T_WHITESPACE) {
                return true;
            }
        }

        return false;
    }

    #[Query]
    private static function isControlStructure(int|string $code): bool
    {
        return in_array($code, [T_IF, T_FOREACH, T_FOR, T_WHILE, T_DO, T_SWITCH, T_TRY], true);
    }

    #[Query]
    private static function structureName(int|string $code): string
    {
        return match ($code) {
            T_IF => 'if',
            T_FOREACH => 'foreach',
            T_FOR => 'for',
            T_WHILE => 'while',
            T_DO => 'do',
            T_SWITCH => 'switch',
            T_TRY => 'try',
            default => 'control structure',
        };
    }

    /**
     * @param list<Token> $tokens
     */
    #[Query]
    private static function nextMeaningful(array $tokens, int $position): ?int
    {
        $count = count($tokens);
        for (; $position < $count; ++$position) {
            if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            return $position;
        }

        return null;
    }
}
