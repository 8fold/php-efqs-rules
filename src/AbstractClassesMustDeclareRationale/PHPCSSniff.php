<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\AbstractClassesMustDeclareRationale\Message;

use Attribute;
use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsPHPCS\AttributeResolver;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * PHPCS resolves attribute names from tokens because it has no AST name
 * resolver. Direct imports, aliases, and fully-qualified names are supported.
 */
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

        $isAbstract = self::isAbstract($tokens, $stackPtr);
        $hasRationale = AttributeResolver::hasAttribute($tokens, $stackPtr, AbstractRationale::class);
        if ($isAbstract) {
            if (
                $hasRationale
                || AttributeResolver::hasAttribute($tokens, $stackPtr, Attribute::class)
            ) {
                return $stackPtr;
            }

            $kind = 'missing';
        } elseif ($hasRationale) {
            $kind = 'misuse';
        } else {
            return $stackPtr;
        }

        $name = self::className($tokens, $stackPtr);
        if ($name === null) {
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
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function isAbstract(array $tokens, int $class): bool
    {
        return self::abstractPosition($tokens, $class) !== null;
    }

    /**
     * The `abstract` modifier may be separated from `class` by other modifiers
     * (`abstract readonly class`), so walk back past them rather than bailing
     * at the first non-abstract token. Attributes sit before `abstract` and are
     * not part of this walk.
     *
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function abstractPosition(array $tokens, int $class): ?int
    {
        for ($position = $class - 1; $position >= 0; --$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_ABSTRACT) {
                return $position;
            }

            if ($code === T_READONLY) {
                continue;
            }

            return null;
        }

        return null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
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
