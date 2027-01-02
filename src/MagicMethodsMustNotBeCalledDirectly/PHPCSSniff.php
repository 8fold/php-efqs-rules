<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\MagicMethods;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\Message;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * @phpstan-type TokenArray array{
 *     code: int|string,
 *     content: string,
 * }
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Methods->value;
    }

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON];
    }

    #[Command]
    public function process(File $phpcsFile, int $stackPtr): void
    {
        /** @var array<int, TokenArray> $tokens */
        $tokens = $phpcsFile->getTokens();
        $methodPtr = self::nextNonEmpty($tokens, $stackPtr + 1);
        if ($methodPtr === null || $tokens[$methodPtr]['code'] !== T_STRING) {
            return;
        }

        $method = $tokens[$methodPtr]['content'];
        if (MagicMethods::fromMethodName($method) === MagicMethods::UnknownMagicMethod) {
            return;
        }

        if (
            $tokens[$stackPtr]['code'] === T_DOUBLE_COLON
            && self::isParentCall($tokens, $stackPtr)
        ) {
            return;
        }

        $open = self::nextNonEmpty($tokens, $methodPtr + 1);
        if ($open === null || $tokens[$open]['code'] !== T_OPEN_PARENTHESIS) {
            return;
        }

        $diagnostic = new stdClass();
        $diagnostic->method = $method;
        $phpcsFile->addError(Message::combined($diagnostic), $methodPtr, self::CODE);
    }

    /**
     * @param array<int, array{code: int|string, content: string}> $tokens
     */
    #[Query]
    private static function isParentCall(array $tokens, int $operator): bool
    {
        $classPtr = self::previousNonEmpty($tokens, $operator - 1);

        return $classPtr !== null && strtolower($tokens[$classPtr]['content']) === 'parent';
    }

    /**
     * @param array<int, array{code: int|string, content: string}> $tokens
     */
    #[Query]
    private static function nextNonEmpty(array $tokens, int $position): ?int
    {
        while (isset($tokens[$position])) {
            if (isset(Tokens::$emptyTokens[$tokens[$position]['code']]) === false) {
                return $position;
            }

            ++$position;
        }

        return null;
    }

    /**
     * @param array<int, array{code: int|string, content: string}> $tokens
     */
    #[Query]
    private static function previousNonEmpty(array $tokens, int $position): ?int
    {
        while ($position >= 0) {
            if (isset(Tokens::$emptyTokens[$tokens[$position]['code']]) === false) {
                return $position;
            }

            --$position;
        }

        return null;
    }
}
