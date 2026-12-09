<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesMustBeFinal;

use Attribute;
use Eightfold\EfqsPHPCS\AttributeResolver;
use Eightfold\EfqsPHPCS\Sniffs\Classes\ClassesShouldBeFinalSniff;
use LogicException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: anonymous classes have their own PHPCS token and
 * modifier tokens are inspected directly before named class declarations.
 */
final class PHPCSSniff implements Sniff
{
    private const string SHOULD_SNIFF = ClassesShouldBeFinalSniff::class;

    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Classes->value;
    }

    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_CLASS];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens */
        $tokens = $phpcsFile->getTokens();

        if (
            self::hasModifier($tokens, $stackPtr, T_FINAL)
            || self::hasModifier($tokens, $stackPtr, T_ABSTRACT)
            || self::hasExtends($tokens, $stackPtr)
            || AttributeResolver::hasAttribute($tokens, $stackPtr, Attribute::class)
        ) {
            return $stackPtr;
        }

        $name = self::className($tokens, $stackPtr);
        if ($name === null) {
            throw new LogicException('A named class could not be located in the PHPCS token stream.');
        }

        $diagnostic = new stdClass();
        $diagnostic->className = $name;
        $diagnostic->shouldVariantActive = isset($phpcsFile->ruleset->sniffs[self::SHOULD_SNIFF]);

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }

    /**
     * @param list<array{code: int|string, content: string, ...}> $tokens
     */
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
}
