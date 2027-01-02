<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\Message;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;

final class PHPCSSniff implements Sniff
{
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::ControlStructures->value;
    }

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_IF, T_ELSEIF];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var array<int, array{code:int|string,content:string,line:int,parenthesis_closer?:int}> $tokens */
        $tokens = $phpcsFile->getTokens();
        $open = $phpcsFile->findNext(T_OPEN_PARENTHESIS, $stackPtr);
        if ($open === false) {
            return $stackPtr;
        }

        $close = $tokens[$open]['parenthesis_closer'] ?? null;
        if (is_int($close) === false) {
            return $stackPtr;
        }

        $depth = 0;
        $operators = [];
        $operands = [];
        $start = $open + 1;
        for ($position = $open + 1; $position < $close; ++$position) {
            $code = $tokens[$position]['code'];
            if ($code === T_OPEN_PARENTHESIS) {
                ++$depth;
            } elseif ($code === T_CLOSE_PARENTHESIS) {
                --$depth;
            }

            if ($depth !== 0 || self::logical($code) === null) {
                continue;
            }

            $operands[] = self::operand($tokens, $start, $position - 1);
            $operators[] = [
                'line' => $tokens[$position]['line'],
                'text' => self::logical($code),
                'left' => count($operands) - 1,
                'right' => count($operands),
            ];
            $start = $position + 1;
        }

        if (count($operators) < 2) {
            return $stackPtr;
        }

        $operands[] = self::operand($tokens, $start, $close - 1);
        foreach ($operators as $operator) {
            if (
                $operator['line'] <= $operands[$operator['left']]['line']
                ||                 $operands[$operator['right']]['line'] !== $operator['line']
            ) {
                $diagnostic = new stdClass();
                $diagnostic->operand = $operands[0]['text'];
                $diagnostic->operator = $operator['text'];
                $phpcsFile->addError(
                    Message::combined($diagnostic),
                    $open,
                    'Diagnostic',
                );
                break;
            }
        }

        return $stackPtr;
    }

    /**
     * @param array<int, array{code:int|string,content:string,line:int,parenthesis_closer?:int}> $tokens
     * @return array{line:int,text:string}
     */
    #[Query]
    private static function operand(array $tokens, int $start, int $end): array
    {
        while ($start <= $end && in_array($tokens[$start]['code'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            ++$start;
        }

        return [
            'line' => $tokens[$start]['line'],
            'text' => $tokens[$start]['content'],
        ];
    }

    #[Query]
    private static function logical(int|string $code): ?string
    {
        return match ($code) {
            T_BOOLEAN_AND => '&&',
            T_BOOLEAN_OR => '||',
            T_LOGICAL_AND => 'and',
            T_LOGICAL_OR => 'or',
            default => null,
        };
    }
}
