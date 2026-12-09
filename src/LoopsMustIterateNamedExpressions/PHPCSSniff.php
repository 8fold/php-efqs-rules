<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustIterateNamedExpressions;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * Detection is token-native: the first meaningful token in each supported loop
 * header segment identifies a direct short or long array literal.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     line: int,
 *     column: int,
 *     parenthesis_closer?: int,
 * }
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    /** @var array<int, array<int, stdClass>> */
    private array $diagnostics = [];

    public static function categoryName(): string
    {
        return PHPCSSniffCategory::ControlStructures->value;
    }

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_FOR, T_FOREACH, T_WHILE];
    }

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
    private static function findDiagnostics(array $tokens): array
    {
        $diagnostics = [];
        foreach ($tokens as $position => $token) {
            if (in_array($token['code'], [T_FOR, T_FOREACH, T_WHILE], true) === false) {
                continue;
            }

            $open = self::nextMeaningful($tokens, $position + 1);
            if ($open === null || $tokens[$open]['code'] !== T_OPEN_PARENTHESIS) {
                continue;
            }

            $close = $tokens[$open]['parenthesis_closer'] ?? null;
            if (is_int($close) === false) {
                continue;
            }

            $segments = self::headerSegments($tokens, $open + 1, $close, $token['code']);
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Inspecting the header segments for one loop token. @phpstan-ignore efqs.loopsShouldNotBeNested (Inspecting the header segments for one loop token.)
            foreach ($segments as $segment) {
                $first = self::nextMeaningful($tokens, $segment['start'], $segment['end']);
                if ($first === null || self::isArrayLiteral($tokens[$first]['code']) === false) {
                    continue;
                }

                $diagnostic = new stdClass();
                $diagnostic->line = $token['line'];
                $diagnostic->column = $token['column'] ?? 1;
                $diagnostic->loop = self::loopName($token['code']);
                $diagnostics[$position] = $diagnostic;
                break;
            }
        }

        ksort($diagnostics);

        return $diagnostics;
    }

    /**
     * @param list<TokenArray> $tokens
     * @return list<array{start: int, end: int}>
     */
    private static function headerSegments(
        array $tokens,
        int $start,
        int $end,
        int|string $loop,
    ): array {
        if ($loop === T_FOREACH) {
            $as = self::nextToken($tokens, $start, $end, T_AS);
            return ($as === null)
                ? []
                : [['start' => $start, 'end' => $as]];
        }

        $segments = [];
        $segmentStart = $start;
        $depth = 0;
        for ($position = $start; $position < $end; ++$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, [T_OPEN_PARENTHESIS, T_OPEN_SHORT_ARRAY, T_OPEN_CURLY_BRACKET], true)) {
                ++$depth;
            } elseif (in_array($code, [T_CLOSE_PARENTHESIS, T_CLOSE_SHORT_ARRAY, T_CLOSE_CURLY_BRACKET], true)) {
                --$depth;
            } elseif (($depth === 0) && ($code === T_SEMICOLON)) {
                $segments[] = ['start' => $segmentStart, 'end' => $position];
                $segmentStart = $position + 1;
            }
        }

        $segments[] = ['start' => $segmentStart, 'end' => $end];

        return $segments;
    }

    /**
     * @param list<TokenArray> $tokens
     */
    private static function nextToken(array $tokens, int $start, int $end, int|string $target): ?int
    {
        for ($position = $start; $position < $end; ++$position) {
            if ($tokens[$position]['code'] === $target) {
                return $position;
            }
        }

        return null;
    }

    /**
     * @param int|string $code
     */
    private static function isArrayLiteral(int|string $code): bool
    {
        return ($code === T_OPEN_SHORT_ARRAY) || ($code === T_ARRAY);
    }

    /**
     * @param int|string $code
     */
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
    private static function nextMeaningful(array $tokens, int $position, ?int $end = null): ?int
    {
        $limit = $end ?? count($tokens);
        for (; $position < $limit; ++$position) {
            if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            return $position;
        }

        return null;
    }
}
