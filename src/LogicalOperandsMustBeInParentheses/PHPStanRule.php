<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PHPStan\Node\FileNode;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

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
