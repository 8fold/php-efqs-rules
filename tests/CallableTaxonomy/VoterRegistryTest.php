<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\ReturnBool;
use Eightfold\EfqsContracts\ReturnString;
use Eightfold\EfqsContracts\ReturnVoid;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodName;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodNameVoter;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnTypeVoter;
use Eightfold\EfqsRules\CallableTaxonomy\UnknownConstraintVoter;
use Eightfold\EfqsRules\CallableTaxonomy\VoterRegistry;
use Eightfold\EfqsRules\Tests\CallableTaxonomy\VoterTestCase;
use PHPUnit\Framework\Attributes\Test;

#[SubclassRationale('PHPUnit test harness requires extending the voter test case base.')]
final class VoterRegistryTest extends VoterTestCase
{
    #[Test]
    public function registry_selects_native_return_voters(): void
    {
        $registry = new VoterRegistry();

        self::assertInstanceOf(
            NativeReturnTypeVoter::class,
            $registry->voterFor($this->constraint(ReturnBool::class)),
        );
        self::assertInstanceOf(
            NativeReturnTypeVoter::class,
            $registry->voterFor($this->constraint(ReturnVoid::class)),
        );
    }

    #[Test]
    public function registry_selects_magic_name_voter_with_expected_method(): void
    {
        $voter = (new VoterRegistry())->voterFor(
            $this->constraint(MagicMethodName::class, expectedMethod: '__toString'),
        );

        self::assertInstanceOf(MagicMethodNameVoter::class, $voter);
    }

    #[Test]
    public function registry_returns_unknown_for_unregistered_constraint(): void
    {
        $voter = (new VoterRegistry())->voterFor($this->constraint(ReturnString::class));

        self::assertInstanceOf(UnknownConstraintVoter::class, $voter);
    }
}
