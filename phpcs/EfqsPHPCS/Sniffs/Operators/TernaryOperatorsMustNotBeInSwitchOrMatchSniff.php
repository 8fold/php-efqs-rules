<?php

declare(strict_types=1);

namespace Eightfold\EfqsPHPCS\Sniffs\Operators;

use Eightfold\EfqsRules\TernaryOperatorsMustNotBeInSwitchOrMatch\PHPCSSniff;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

final class TernaryOperatorsMustNotBeInSwitchOrMatchSniff implements Sniff
{
    private PHPCSSniff $sniff;

    public function __construct()
    {
        $this->sniff = new PHPCSSniff();
    }

    /** @return list<int|string> */
    public function register(): array
    {
        return $this->sniff->register();
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $this->sniff->process($phpcsFile, $stackPtr);
    }
}
