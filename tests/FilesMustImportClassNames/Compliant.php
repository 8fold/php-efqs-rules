<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use Eightfold\EfqsContracts\AbstractRationale;
use DateTime;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPCSSniff;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;

// An extends reference uses the imported unqualified name.
/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[AbstractRationale('This fixture extends a generic analyzer base for import checks.')]
abstract class CompliantExtension extends PHPStanRuleMust
{
}

/**
 * A parameter type declaration (see the signature) uses the imported name.
 *
 * @return array{PHPStanRule, string, Scope, DateTime, PHPCSSniff|null}
 */
#[StandaloneFunction]
function compliantReferences(Scope $scope): array
{
    // Instantiation uses the imported unqualified name.
    $rule = new PHPStanRule();

    // A static call uses the imported unqualified name.
    $identifier = PHPStanRule::identifier();

    // SPL classes are imported too; global classes are not exempt.
    $now = new DateTime();

    // A fully qualified name in a docblock is compliant: the reference may
    // never be exercised by the file's code.
    /** @var \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPCSSniff|null */
    $sniff = null;

    return [$rule, $identifier, $scope, $now, $sniff];
}
