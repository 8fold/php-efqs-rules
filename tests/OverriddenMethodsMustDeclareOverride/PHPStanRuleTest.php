<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Diagnostics;


use Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride\Message;
use Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride\PHPStanRule;
use LogicException;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends RuleTestCase<PHPStanRule>
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class PHPStanRuleTest extends RuleTestCase
{
    private const string IDENTIFIER = 'efqs.overriddenMethodsMustDeclareOverride';

    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/Contract.php';
        require_once __DIR__ . '/AbstractParent.php';
        require_once __DIR__ . '/ConcreteParent.php';
        require_once __DIR__ . '/PrivateParent.php';
        require_once __DIR__ . '/NoAncestor.php';
        require_once __DIR__ . '/NoncompliantContract.php';
        require_once __DIR__ . '/NoncompliantConcreteParent.php';
        require_once __DIR__ . '/Compliant.php';
        require_once __DIR__ . '/AbstractCompliant.php';
        require_once __DIR__ . '/Trait.php';
        require_once __DIR__ . '/TraitChild.php';
        require_once __DIR__ . '/AliasParent.php';
        require_once __DIR__ . '/TraitAliasSource.php';
        require_once __DIR__ . '/TraitAlias.php';
        require_once __DIR__ . '/PrivateCompliant.php';
        require_once __DIR__ . '/EnumCompliant.php';
        require_once __DIR__ . '/Noncompliant.php';
        require_once __DIR__ . '/AnonymousFactory.php';

        parent::setUpBeforeClass();
    }

    protected function getRule(): PHPStanRule
    {
        return new PHPStanRule();
    }

    #[Test]
    #[Group('phpstan')]
    public function compliant_methods_have_no_diagnostics(): void
    {
        parent::analyse([__DIR__ . '/Compliant.php'], []);
        parent::analyse([__DIR__ . '/AbstractCompliant.php'], []);
        parent::analyse([__DIR__ . '/TraitChild.php'], []);
        parent::analyse([
            __DIR__ . '/TraitAliasSource.php',
            __DIR__ . '/TraitAlias.php',
        ], []);
        parent::analyse([__DIR__ . '/PrivateCompliant.php'], []);
        parent::analyse([__DIR__ . '/EnumCompliant.php'], []);
    }

    #[Test]
    #[Group('phpstan')]
    public function each_unmarked_concrete_override_is_reported(): void
    {
        $expected = [];
        foreach (Diagnostics::noncompliant() as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                throw new LogicException('Diagnostics entries must carry an integer line.');
            }

            $expected[] = [
                Message::main($diagnostic),
                $diagnostic->line,
                Message::help($diagnostic),
            ];
        }

        parent::analyse([
            __DIR__ . '/Noncompliant.php',
            __DIR__ . '/AnonymousFactory.php',
        ], $expected);
    }

    #[Test]
    #[Group('phpstan')]
    public function diagnostics_cannot_be_ignored(): void
    {
        $errors = [
            ...$this->gatherAnalyserErrors([__DIR__ . '/Noncompliant.php']),
            ...$this->gatherAnalyserErrors([__DIR__ . '/AnonymousFactory.php']),
        ];

        parent::assertCount(count(Diagnostics::noncompliant()), $errors);
        foreach ($errors as $error) {
            parent::assertFalse($error->canBeIgnored());
            parent::assertSame(self::IDENTIFIER, $error->getIdentifier());
        }
    }
}
