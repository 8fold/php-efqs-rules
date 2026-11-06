<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Detector;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

// An extends reference uses the imported unqualified name.
/**
 * @extends PHPStanRuleMust<FileNode>
 */
abstract class CompliantExtension extends PHPStanRuleMust
{
}

/**
 * A parameter type declaration (see the signature) uses the imported name.
 *
 * @return array{PHPStanRule, list<stdClass>, Scope}
 */
function compliantReferences(Scope $scope): array
{
    // Instantiation uses the imported unqualified name.
    $rule = new PHPStanRule();

    // A static call uses the imported unqualified name.
    $diagnostics = Detector::detect('<?php echo 1;');

    return [$rule, $diagnostics, $scope];
}
