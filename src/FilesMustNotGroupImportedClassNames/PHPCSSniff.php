<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames\Message;

use LogicException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;

use Eightfold\EfqsRules\PHPCSSniffCategory;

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
        return [T_OPEN_USE_GROUP];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string}> $tokens */
        $tokens = $phpcsFile->getTokens();
        $last = count($tokens) - 1;

        $use = $stackPtr;
        while ($use > 0 && $tokens[$use]['code'] !== T_USE) {
            --$use;
        }

        $close = $stackPtr;
        while ($close < $last && $tokens[$close]['code'] !== T_CLOSE_USE_GROUP) {
            ++$close;
        }

        if (
            $tokens[$use]['code'] !== T_USE
            || $tokens[$close]['code'] !== T_CLOSE_USE_GROUP
        ) {
            throw new LogicException('A group use declaration could not be located in the PHPCS token stream.');
        }

        // Quote the declaration as written, from after `use` through the
        // closing brace, so spacing survives verbatim.
        $operand = '';
        for ($position = $use + 1; $position <= $close; ++$position) {
            $operand .= $tokens[$position]['content'];
        }

        $diagnostic = new stdClass();
        $diagnostic->operand = substr($operand, 1);

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $use,
            self::CODE,
        );

        return $stackPtr;
    }
}
