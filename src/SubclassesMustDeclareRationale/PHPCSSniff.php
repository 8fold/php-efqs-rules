<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\SubclassesMustDeclareRationale\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsPHPCS\AttributeResolver;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_CLASS];
    }

    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Classes->value;
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens */
        $tokens = $phpcsFile->getTokens();

        $name = self::className($tokens, $stackPtr);
        if ($name === null || self::isAbstract($tokens, $stackPtr)) {
            return $stackPtr;
        }

        $hasExtends = self::hasExtends($tokens, $stackPtr);
        $hasRationale = AttributeResolver::hasAttribute($tokens, $stackPtr, SubclassRationale::class);
        if ($hasExtends) {
            if ($hasRationale) {
                return $stackPtr;
            }

            $kind = 'missing';
        } elseif ($hasRationale) {
            $kind = 'misuse';
        } else {
            return $stackPtr;
        }

        $diagnostic = new stdClass();
        $diagnostic->className = $name;
        $diagnostic->kind = $kind;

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
    /**
     * @param list<array{code: int|string, content: string, ...}> $tokens
     */
    #[Query]
    private static function isAbstract(array $tokens, int $class): bool
    {
        for ($position = $class - 1; $position >= 0; --$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_ABSTRACT) {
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
}
