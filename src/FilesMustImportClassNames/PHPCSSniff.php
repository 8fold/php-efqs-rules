<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: PHPCS carries qualified names as single
 * T_NAME_QUALIFIED or T_NAME_FULLY_QUALIFIED tokens, so positions are correct
 * by construction. Import use declarations are exempt, while trait use stays
 * flagged, matching the AST detection. Docblocks and string literals are
 * exempt by token type.
 */
final class PHPCSSniff implements Sniff
{
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Files->value;
    }

    private const string CODE = 'Diagnostic';

    /**
     * Tokens that close the statement a name belongs to; reaching one while
     * scanning back means the name is not part of a use statement.
     */
    private const array STATEMENT_ENDS = [
        T_SEMICOLON,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        T_CLOSE_TAG,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_USE_GROUP,
        T_CLOSE_USE_GROUP,
    ];

    /** Scopes in which `use` imports a trait, never a class name. */
    private const array CLASS_LIKE = [T_CLASS, T_TRAIT, T_ANON_CLASS, T_ENUM];

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        /**
         * @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
         */
        $tokens = $phpcsFile->getTokens();

        if (self::isImportUse($tokens, $stackPtr)) {
            return $stackPtr;
        }

        $diagnostic = new stdClass();
        $diagnostic->operand = $tokens[$stackPtr]['content'];

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }

    /**
     * The name belongs to a use statement only when `use` is the statement's
     * keyword; trait use sits inside a class-like scope and is not exempt.
     *
     * @param list<array{code: int|string, conditions: array<int, int|string>, ...}> $tokens
     */
    private static function isImportUse(array $tokens, int $position): bool
    {
        for ($statement = $position - 1; $statement >= 0; --$statement) {
            $code = $tokens[$statement]['code'];
            if (in_array($code, self::STATEMENT_ENDS, true)) {
                return false;
            }

            if ($code === T_USE) {
                return array_intersect(self::CLASS_LIKE, $tokens[$position]['conditions']) === [];
            }

            if ($code === T_NAMESPACE) {
                return true;
            }
        }

        return false;
    }
}
