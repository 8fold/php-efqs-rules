<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\PHPStanRuleMust;
use stdClass;

final class PHPStanRule extends PHPStanRuleMust
{
    /** @return list<stdClass> */
    protected function detect(string $source): array
    {
        return Detector::detect($source);
    }

    protected function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    protected function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }
}
