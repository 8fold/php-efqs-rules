<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesMustBeStandalone;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ClassesMustBeStandalone\Message;

use Attribute;
use Eightfold\EfqsPHPCS\AttributeResolver;
use LogicException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS suppression annotations are controlled by the consumer; this MUST
 * convention is non-ignorable only when annotations are disabled for the run.
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Classes->value;
    }

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_CLASS];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens */
        $tokens = $phpcsFile->getTokens();

        if (
            self::hasModifier($tokens, $stackPtr, T_ABSTRACT)
            || AttributeResolver::hasAttribute($tokens, $stackPtr, Attribute::class)
        ) {
            return $stackPtr;
        }

        $name = self::className($tokens, $stackPtr);
        if ($name === null) {
            throw new LogicException('A named class could not be located in the PHPCS token stream.');
        }

        if (self::hasModifier($tokens, $stackPtr, T_FINAL) === false) {
            self::report($phpcsFile, $stackPtr, $name, 'final');
        }

        if (self::hasExtends($tokens, $stackPtr)) {
            self::report($phpcsFile, $stackPtr, $name, 'extends');
        }

        return $stackPtr;
    }

    /**
     * @param list<array{code: int|string, content: string, ...}> $tokens
     */
    #[Query]
    private static function hasModifier(array $tokens, int $class, int $modifier): bool
    {
        for ($position = $class - 1; $position >= 0; --$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === $modifier) {
                return true;
            }

            if (
                in_array(
                    $code,
                    [
                        T_OPEN_TAG,
                        T_OPEN_TAG_WITH_ECHO,
                        T_CLOSE_TAG,
                        T_SEMICOLON,
                        T_OPEN_CURLY_BRACKET,
                        T_CLOSE_CURLY_BRACKET,
                    ],
                    true
                )
            ) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param list<array{code: int|string, content: string, ...}> $tokens
     */
    #[Query]
    private static function hasExtends(array $tokens, int $class): bool
    {
        for ($position = $class + 1, $count = count($tokens); $position < $count; ++$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_EXTENDS) {
                return true;
            }

            if (in_array($code, [T_OPEN_CURLY_BRACKET, T_SEMICOLON], true)) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param list<array{code: int|string, content: string, ...}> $tokens
     */
    #[Query]
    private static function className(array $tokens, int $class): ?string
    {
        for ($position = $class + 1, $count = count($tokens); $position < $count; ++$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_STRING) {
                return $tokens[$position]['content'];
            }

            return null;
        }

        return null;
    }

    #[Command]
    private static function report(File $phpcsFile, int $stackPtr, string $name, string $violation): void
    {
        $diagnostic = new stdClass();
        $diagnostic->className = $name;
        $diagnostic->violation = $violation;

        $phpcsFile->addError(Message::combined($diagnostic), $stackPtr, self::CODE);
    }
}
