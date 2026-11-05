<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use LogicException;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'LogicalOperandNotInParentheses';

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        $violations = Detector::detect($phpcsFile->getTokensAsString(0, $phpcsFile->numTokens, true));
        $next = 0;
        $offset = 0;

        for ($position = 0; $position < $phpcsFile->numTokens && $next < count($violations); ++$position) {
            $end = $offset + strlen($phpcsFile->getTokensAsString($position, 1, true));
            while ($next < count($violations) && $violations[$next]->offset < $end) {
                $violation = $violations[$next];
                $phpcsFile->addError(
                    Message::full($violation->operand, $violation->operator, $violation->enclosing),
                    $position,
                    self::CODE,
                );
                ++$next;
            }
            $offset = $end;
        }

        if ($next !== count($violations)) {
            throw new LogicException('A logical operand could not be located in the PHPCS token stream.');
        }

        return $phpcsFile->numTokens;
    }
}
