<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\LoopsShouldNotBeDeclaredInsideClosures\Message;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * SHOULD conventions report warnings. PHPCS consumers can suppress warnings
 * or configure warning handling for the run.
 *
 * Detection is token-native: loop tokens are matched to their nearest callable
 * span, and generator callable spans are exempted.
 *
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 *     line: int,
 *     column: int,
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
        $callables = self::callableSpans($tokens);
        $diagnostics = [];

        foreach ($tokens as $position => $token) {
            if (self::isLoopToken($token['code']) === false || self::isDoWhileTail($tokens, $position)) {
                continue;
            }

            $callable = self::enclosingCallable($position, $callables);
            if (
                ($callable === null)
                || ($callable['closure'] === false)
                || $callable['generator']
            ) {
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
        if (($previous === null) || ($tokens[$previous]['code'] !== T_CLOSE_CURLY_BRACKET)) {
            return false;
        }

        $opener = $tokens[$previous]['scope_opener'] ?? null;
        if (is_int($opener) === false) {
            return false;
        }

        $do = self::previousMeaningful($tokens, $opener - 1);

        return ($do !== null) && ($tokens[$do]['code'] === T_DO);
    }

    /**
     * @param list<TokenArray> $tokens
     * @return list<array{start: int, end: int, closure: bool, generator: bool}>
     */
    #[Query]
    private static function callableSpans(array $tokens): array
    {
        $raw = [];
        foreach ($tokens as $token) {
            $isClosure = $token['code'] === T_CLOSURE;
            if (($isClosure === false) && ($token['code'] !== T_FUNCTION)) {
                continue;
            }

            $open = $token['scope_opener'] ?? null;
            $close = $token['scope_closer'] ?? null;
            if (is_int($open) && is_int($close)) {
                $raw[] = [
                    'start' => $open,
                    'end' => $close,
                    'closure' => $isClosure,
                ];
            }
        }

        $spans = [];
        foreach ($raw as $span) {
            $spans[] = [
                'start' => $span['start'],
                'end' => $span['end'],
                'closure' => $span['closure'],
                'generator' => self::containsYield($tokens, $span, $raw),
            ];
        }

        return $spans;
    }

    /**
     * @param list<TokenArray> $tokens
     * @param array{start: int, end: int, closure: bool} $span
     * @param list<array{start: int, end: int, closure: bool}> $allSpans
     */
    #[Query]
    private static function containsYield(array $tokens, array $span, array $allSpans): bool
    {
        for ($position = $span['start'] + 1; $position < $span['end']; ++$position) {
            $nestedEnd = self::nestedCallableEnd($position, $span, $allSpans);
            if ($nestedEnd !== null) {
                $position = $nestedEnd;
                continue;
            }

            if (in_array($tokens[$position]['code'], [T_YIELD, T_YIELD_FROM], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{start: int, end: int, closure: bool, generator: bool}> $spans
     * @return array{start: int, end: int, closure: bool, generator: bool}|null
     */
    #[Query]
    private static function enclosingCallable(int $position, array $spans): ?array
    {
        $match = null;
        foreach ($spans as $span) {
            if (
                ($position < $span['start'])
                || ($position > $span['end'])
                || (($match !== null) && (($span['end'] - $span['start']) >= ($match['end'] - $match['start'])))
            ) {
                continue;
            }

            $match = $span;
        }

        return $match;
    }

    /**
     * @param array{start: int, end: int, closure: bool} $current
     * @param list<array{start: int, end: int, closure: bool}> $spans
     */
    #[Query]
    private static function nestedCallableEnd(int $position, array $current, array $spans): ?int
    {
        foreach ($spans as $span) {
            if (
                ($span['start'] <= $current['start'])
                || ($span['end'] >= $current['end'])
                || ($position < $span['start'])
                || ($position > $span['end'])
            ) {
                continue;
            }

            return $span['end'];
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
