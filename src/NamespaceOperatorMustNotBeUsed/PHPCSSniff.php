<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed\Message;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: PHPCS carries every namespace-relative name as a
 * single T_NAME_RELATIVE token. Declarations, imports, docblocks, and string
 * literals never produce that token.
 */
final class PHPCSSniff implements Sniff
{
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Files->value;
    }

    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_NAME_RELATIVE];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{content: string}> $tokens */
        $tokens = $phpcsFile->getTokens();

        $diagnostic = new stdClass();
        $diagnostic->operand = $tokens[$stackPtr]['content'];

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }
}
