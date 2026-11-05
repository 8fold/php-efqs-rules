<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Placeholder until the diagnostic tests are approved; reports nothing.
 */
final class PHPCSSniff implements Sniff
{
    /** @return list<int|string> */
    public function register(): array
    {
        return [T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
    }
}
