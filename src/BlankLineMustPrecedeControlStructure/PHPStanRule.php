<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

/**
 * Stub for the red-test gate; detection is implemented in the implementation gate.
 *
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared MUST analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /** @return list<stdClass> */
    protected static function detect(Node $node, Scope $scope): array
    {
        return [];
    }

    protected static function main(stdClass $diagnostic): string
    {
        return 'Control structures MUST be preceded by a blank line.';
    }

    protected static function help(stdClass $diagnostic): string
    {
        return 'Separate sequential control structures with one or more blank lines.';
    }
}
