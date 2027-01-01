<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure;

use Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure\Message;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

final class PHPCSSniff implements Sniff
{
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::ControlStructures->value;
    }

    private const string CODE = 'Diagnostic';

    /** @var array<int, array<int, stdClass>> */
    private array $diagnostics = [];

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_IF, T_FOREACH, T_FOR, T_WHILE, T_DO, T_SWITCH, T_TRY];
    }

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
     * @param list<array{code: int|string, content: string, line: int, column: int}> $tokens
     * @return array<int, stdClass>
     */
    private static function findDiagnostics(array $tokens): array
    {
        $diagnostics = [];
        foreach ($tokens as $position => $token) {
            $code = $token['code'];
            if (
                in_array($code, [T_IF, T_FOREACH, T_FOR, T_WHILE, T_DO, T_SWITCH, T_TRY], true) === false
                || self::isDoWhileTail($tokens, $position)
            ) {
                continue;
            }

            $previous = self::previousMeaningful($tokens, $position - 1);
            if (
                $previous === null
                || in_array($tokens[$previous]['code'], [T_SEMICOLON, T_CLOSE_CURLY_BRACKET], true) === false
            ) {
                continue;
            }

            $startLine = self::attachedStartLine($tokens, $position);
            $previousLine = $startLine - 1;
            $lineHasContent = false;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Scan one source line for non-whitespace tokens. @phpstan-ignore efqs.loopsShouldNotBeNested
            foreach ($tokens as $candidate) {
                if ($candidate['line'] !== $previousLine) {
                    continue;
                }
                if (in_array($candidate['code'], Tokens::$emptyTokens, true) === false) {
                    $lineHasContent = true;
                    break;
                }
            }
            if ($lineHasContent) {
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
     * @param list<array{code: int|string, content: string, line: int, column: int}> $tokens
     */
    private static function isDoWhileTail(array $tokens, int $position): bool
    {
        if ($tokens[$position]['code'] !== T_WHILE) {
            return false;
        }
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
     * @param list<array{code: int|string, content: string, line: int, column: int}> $tokens
     */
    private static function attachedStartLine(array $tokens, int $position): int
    {
        $line = $tokens[$position]['line'];
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            $code = $tokens[$cursor]['code'];
            if (in_array($code, [T_COMMENT, T_DOC_COMMENT, T_PHPCS_IGNORE], true)) {
                $line = $tokens[$cursor]['line'];
                continue;
            }
            if ($code === T_WHITESPACE) {
                if (substr_count($tokens[$cursor]['content'], "\n") > 1) {
                    break;
                }
                continue;
            }
            break;
        }
        return $line;
    }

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
     * @param list<array{code: int|string, content: string, line: int, column: int}> $tokens
     */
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
