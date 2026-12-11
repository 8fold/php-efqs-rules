<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

final class PHPCSSniff implements Sniff
{
    /** @return list<int|string> */
    public function register(): array
    {
        return [];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        return $stackPtr;
    }
}
