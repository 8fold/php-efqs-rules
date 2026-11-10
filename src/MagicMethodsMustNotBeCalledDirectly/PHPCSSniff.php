<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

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
    /** @var array<string, true> */
    private const array MAGIC_METHODS = [
        '__construct' => true,
        '__destruct' => true,
        '__call' => true,
        '__callstatic' => true,
        '__get' => true,
        '__set' => true,
        '__isset' => true,
        '__unset' => true,
        '__sleep' => true,
        '__wakeup' => true,
        '__serialize' => true,
        '__unserialize' => true,
        '__tostring' => true,
        '__invoke' => true,
        '__set_state' => true,
        '__clone' => true,
        '__debuginfo' => true,
    ];

    private const string CODE = 'Diagnostic';

    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Methods->value;
    }

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        /** @var array<int, TokenArray> $tokens */
        $tokens = $phpcsFile->getTokens();
        $methodPtr = self::nextNonEmpty($tokens, $stackPtr + 1);
        if ($methodPtr === null || $tokens[$methodPtr]['code'] !== T_STRING) {
            return;
        }

        $method = $tokens[$methodPtr]['content'];
        if (isset(self::MAGIC_METHODS[strtolower($method)]) === false) {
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
    private static function isParentCall(array $tokens, int $operator): bool
    {
        $classPtr = self::previousNonEmpty($tokens, $operator - 1);

        return $classPtr !== null && strtolower($tokens[$classPtr]['content']) === 'parent';
    }

    /**
     * @param array<int, array{code: int|string, content: string}> $tokens
     */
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
