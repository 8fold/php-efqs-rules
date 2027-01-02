<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustBeDeclaredOnOneLine;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsMustBeDeclaredOnOneLine\Message;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * Detection is token-native: a supported loop is reported when its matching
 * header parentheses are on different source lines.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     line: int,
 *     column: int,
 *     parenthesis_closer?: int,
 *     scope_opener?: int,
 * }
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    /** @var array<int, array<int, stdClass>> */
    private array $diagnostics = [];

    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::ControlStructures->value;
    }

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_FOR, T_FOREACH, T_WHILE];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $fileId = spl_object_id($phpcsFile);
        if (isset($this->diagnostics[$fileId]) === false) {
            /** @var list<TokenArray> $tokens */
            $tokens = $phpcsFile->getTokens();
            $this->diagnostics[$fileId] = self::findDiagnostics($tokens);
        }

        $diagnostic = $this->diagnostics[$fileId][$stackPtr] ?? null;
        if ($diagnostic !== null) {
            $phpcsFile->addError(
                Message::combined($diagnostic),
                $stackPtr,
                self::CODE,
            );
        }

        return $stackPtr;
    }

    /**
     * @param list<TokenArray> $tokens
     * @return array<int, stdClass>
     */
    #[Query]
    private static function findDiagnostics(array $tokens): array
    {
        $diagnostics = [];
        foreach ($tokens as $position => $token) {
            if (in_array($token['code'], [T_FOR, T_FOREACH, T_WHILE], true) === false) {
                continue;
            }

            if (($token['code'] === T_WHILE) && self::isDoWhileTail($tokens, $position)) {
                continue;
            }

            $open = self::nextMeaningful($tokens, $position + 1);
            if ($open === null || $tokens[$open]['code'] !== T_OPEN_PARENTHESIS) {
                continue;
            }

            $close = $tokens[$open]['parenthesis_closer'] ?? null;
            if (is_int($close) === false || $tokens[$open]['line'] === $tokens[$close]['line']) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->line = $token['line'];
            $diagnostic->column = $token['column'] ?? 1;
            $diagnostic->loop = self::loopName($token['code']);
            $diagnostics[$position] = $diagnostic;
        }

        ksort($diagnostics);

        return $diagnostics;
    }

    /**
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function isDoWhileTail(array $tokens, int $position): bool
    {
        $previous = self::previousMeaningful($tokens, $position - 1);
        if ($previous === null) {
            return false;
        }

        if ($tokens[$previous]['code'] === T_CLOSE_CURLY_BRACKET) {
            $opener = $tokens[$previous]['scope_opener'] ?? null;
            if (is_int($opener) === false) {
                return false;
            }

            $do = self::previousMeaningful($tokens, $opener - 1);

            return $do !== null && $tokens[$do]['code'] === T_DO;
        }

        $depth = 0;
        for ($cursor = $previous; $cursor >= 0; --$cursor) {
            $code = $tokens[$cursor]['code'];
            if (in_array($code, [T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_CURLY_BRACKET], true)) {
                ++$depth;
                continue;
            }

            if (in_array($code, [T_OPEN_PARENTHESIS, T_OPEN_SQUARE_BRACKET, T_OPEN_CURLY_BRACKET], true)) {
                --$depth;
                continue;
            }

            if ($depth !== 0) {
                continue;
            }

            if ($code === T_DO) {
                return true;
            }

            if ($cursor !== $previous && $code === T_SEMICOLON) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param int|string $code
     */
    #[Query]
    private static function loopName(int|string $code): string
    {
        return match ($code) {
            T_FOR => 'for',
            T_FOREACH => 'foreach',
            T_WHILE => 'while',
            default => 'loop',
        };
    }

    /**
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function nextMeaningful(array $tokens, int $position): ?int
    {
        for (; $position < count($tokens); ++$position) {
            if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            return $position;
        }

        return null;
    }

    /**
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function previousMeaningful(array $tokens, int $position): ?int
    {
        for (; $position >= 0; --$position) {
            if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            return $position;
        }

        return null;
    }
}
