<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use RuntimeException;

/**
 * @implements Rule<FileNode>
 */
final class PHPStanRule implements Rule
{
    private static function identifier(): string
    {
        return 'efqs.' . lcfirst(basename(__DIR__));
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $errors = [];
        foreach (Detector::detect($source) as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(Message::main($diagnostic))
                ->line($diagnostic->line)
                ->tip(Message::help($diagnostic))
                ->identifier(self::identifier())
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }
}
