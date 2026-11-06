<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Stub pending implementation (gate 6): reports nothing.
 */
final class PHPCSSniff implements Sniff
{
    /** @return list<int|string> */
    public function register(): array
    {
        return [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        return $phpcsFile->numTokens;
    }
}
