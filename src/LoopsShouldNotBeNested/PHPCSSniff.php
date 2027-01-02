<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsShouldNotBeNested;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsShouldNotBeNested\Message;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * SHOULD conventions report warnings. PHPCS consumers can suppress warnings
 * or configure warning handling for the run.
 *
 * Detection is token-native: loop body spans are recovered from PHPCS's token
 * relationships, and callable scopes reset the nesting depth.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     line: int,
 *     column: int,
 *     parenthesis_closer?: int,
 *     scope_opener?: int,
 *     scope_closer?: int,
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
        return [T_DO, T_FOR, T_FOREACH, T_WHILE];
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
            $phpcsFile->addWarning(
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
        $loops = [];
        foreach ($tokens as $position => $token) {
            if (self::isLoopToken($token['code']) === false || self::isDoWhileTail($tokens, $position)) {
                continue;
            }

            $loops[$position] = [
                'start' => $position,
                'bodyStart' => self::bodyStart($tokens, $position),
                'bodyEnd' => 0,
                'loop' => self::loopName($token['code']),
            ];
        }

        $cache = [];
        foreach (array_keys($loops) as $position) {
            $loops[$position]['bodyEnd'] = self::loopEnd($tokens, $position, $loops, $cache);
        }

        $callables = self::callableSpans($tokens);
        $diagnostics = [];
        foreach ($loops as $position => $loop) {
            $depth = 1;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Extraction declined: the scan closes over the loop-span map; parameters cost more than the nest. @phpstan-ignore efqs.loopsShouldNotBeNested (Extraction declined: the scan closes over the loop-span map; parameters cost more than the nest.)
            foreach ($loops as $outerPosition => $outer) {
                if (
                    $outerPosition >= $position
                    || $position < $outer['bodyStart']
                    || $position > $outer['bodyEnd']
                    || self::crossesCallable($outerPosition, $position, $callables)
                ) {
                    continue;
                }

                ++$depth;
            }

            if ($depth < 2) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->line = $tokens[$position]['line'];
            $diagnostic->column = $tokens[$position]['column'] ?? 1;
            $diagnostic->depth = $depth;
            $diagnostic->loop = $loop['loop'];
            $diagnostics[$position] = $diagnostic;
        }

        ksort($diagnostics);

        return $diagnostics;
    }

    /**
     * @param int|string $code
     */
    #[Query]
    private static function isLoopToken(int|string $code): bool
    {
        return in_array($code, [T_DO, T_FOR, T_FOREACH, T_WHILE], true);
    }

    /**
     * @param int|string $code
     */
    #[Query]
    private static function loopName(int|string $code): string
    {
        return match ($code) {
            T_DO => 'do',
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
    private static function isDoWhileTail(array $tokens, int $position): bool
    {
        $previous = self::previousMeaningful($tokens, $position - 1);
        if ($previous === null || $tokens[$previous]['code'] !== T_CLOSE_CURLY_BRACKET) {
            return false;
        }

        $opener = $tokens[$previous]['scope_opener'] ?? null;
        if (is_int($opener) === false) {
            return false;
        }

        $do = self::previousMeaningful($tokens, $opener - 1);

        return $do !== null && $tokens[$do]['code'] === T_DO;
    }

    /**
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function bodyStart(array $tokens, int $position): int
    {
        $code = $tokens[$position]['code'];
        if ($code === T_DO) {
            return self::nextMeaningful($tokens, $position + 1) ?? $position;
        }

        $close = $tokens[$position]['parenthesis_closer'] ?? null;
        if (is_int($close) === false) {
            return $position;
        }

        return self::nextMeaningful($tokens, $close + 1) ?? $position;
    }

    /**
     * @param list<TokenArray> $tokens
     * @param array<int, array{start: int, bodyStart: int, bodyEnd: int, loop: string}> $loops
     * @param array<int, int> $cache
     */
    #[Query]
    private static function loopEnd(array $tokens, int $position, array $loops, array &$cache): int
    {
        if (isset($cache[$position])) {
            return $cache[$position];
        }

        $start = self::bodyStart($tokens, $position);
        if ($start === $position) {
            return $cache[$position] = $position;
        }

        $token = $tokens[$start];
        $scopeCloser = $token['scope_closer'] ?? null;
        if ($token['code'] === T_OPEN_CURLY_BRACKET && is_int($scopeCloser)) {
            return $cache[$position] = $scopeCloser;
        }

        if (isset($loops[$start])) {
            return $cache[$position] = self::loopEnd($tokens, $start, $loops, $cache);
        }

        return $cache[$position] = self::statementEnd($tokens, $start, $loops, $cache);
    }

    /**
     * @param list<TokenArray> $tokens
     * @param array<int, array{start: int, bodyStart: int, bodyEnd: int, loop: string}> $loops
     * @param array<int, int> $cache
     */
    #[Query]
    private static function statementEnd(array $tokens, int $start, array $loops, array &$cache): int
    {
        $depth = 0;
        $count = count($tokens);

        for ($position = $start; $position < $count; ++$position) {
            if ($position !== $start && isset($loops[$position])) {
                $position = self::loopEnd($tokens, $position, $loops, $cache);
                continue;
            }

            $code = $tokens[$position]['code'];
            if (
                in_array($code, [
                T_OPEN_PARENTHESIS,
                T_OPEN_SQUARE_BRACKET,
                T_OPEN_CURLY_BRACKET,
                ], true)
            ) {
                ++$depth;
                continue;
            }

            if (
                in_array($code, [
                T_CLOSE_PARENTHESIS,
                T_CLOSE_SQUARE_BRACKET,
                T_CLOSE_CURLY_BRACKET,
                ], true)
            ) {
                if ($depth === 0) {
                    return $position;
                }

                --$depth;
                continue;
            }

            if ($depth === 0 && $code === T_SEMICOLON) {
                return $position;
            }
        }

        return max($start, $count - 1);
    }

    /**
     * @param list<TokenArray> $tokens
     * @return list<array{start: int, end: int}>
     */
    #[Query]
    private static function callableSpans(array $tokens): array
    {
        $spans = [];
        foreach ($tokens as $token) {
            if (in_array($token['code'], [T_FUNCTION, T_CLOSURE], true) === false) {
                continue;
            }

            $open = $token['scope_opener'] ?? null;
            $close = $token['scope_closer'] ?? null;
            if (is_int($open) && is_int($close)) {
                $spans[] = ['start' => $open, 'end' => $close];
            }
        }

        return $spans;
    }

    /**
     * @param list<array{start: int, end: int}> $callables
     */
    #[Query]
    private static function crossesCallable(int $outer, int $inner, array $callables): bool
    {
        foreach ($callables as $callable) {
            if (
                $outer < $callable['start']
                && $inner >= $callable['start']
                && $inner <= $callable['end']
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<TokenArray> $tokens
     */
    #[Query]
    private static function nextMeaningful(array $tokens, int $position): ?int
    {
        for ($count = count($tokens); $position < $count; ++$position) {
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
