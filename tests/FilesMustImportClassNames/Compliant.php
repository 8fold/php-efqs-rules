<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use DateTime;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Detector;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use StdClass;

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
 * @return array{PHPStanRule, list<StdClass>, Scope, DateTime}
 */
function compliantReferences(Scope $scope): array
{
    // Instantiation uses the imported unqualified name.
    $rule = new PHPStanRule();

    // A static call uses the imported unqualified name.
    $diagnostics = Detector::detect('<?php echo 1;');

    // SPL classes are imported too; global classes are not exempt.
    $now = new DateTime();

    // A fully qualified name in a docblock is compliant: the reference may
    // never be exercised by the file's code.
    /** @var \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPCSSniff|null */
    $sniff = null;

    return [$rule, $diagnostics, $scope, $now];
}
