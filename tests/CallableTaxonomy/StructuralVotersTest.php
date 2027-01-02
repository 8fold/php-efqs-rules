<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;
use Eightfold\EfqsRules\CallableTaxonomy\NativeAttributeVoter;
use Eightfold\EfqsRules\CallableTaxonomy\ThrowsExceptionVoter;
use Eightfold\EfqsRules\CallableTaxonomy\UnknownConstraintVoter;
use Eightfold\EfqsRules\Tests\CallableTaxonomy\VoterTestCase;
use NoDiscard;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Expression;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

#[SubclassRationale('PHPUnit test harness requires extending the voter test case base.')]
final class StructuralVotersTest extends VoterTestCase
{
    #[Test]
    public function native_attribute_presence_is_yes_and_absence_is_no(): void
    {
        $voter = new NativeAttributeVoter(NoDiscard::class);
        $attribute = new AttributeGroup([new Attribute(new Name('NoDiscard'))]);
        $present = $voter->vote(
            $this->standalone('int', [$attribute]),
            $this->scope(),
            $this->constraint(),
        );
        $absent = $voter->vote(
            $this->standalone('int'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Yes, $present->state);
        self::assertSame(EvidenceState::No, $absent->state);
    }

    #[Test]
    public function direct_throw_is_yes(): void
    {
        $throw = new Throw_(new New_(new Name(RuntimeException::class)));
        $vote = (new ThrowsExceptionVoter())->vote(
            $this->method('assertReady', 'void', [new Expression($throw)]),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Yes, $vote->state);
    }

    #[Test]
    public function absent_direct_throw_is_unknown_not_no(): void
    {
        $vote = (new ThrowsExceptionVoter())->vote(
            $this->method('collect', 'void', []),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Unknown, $vote->state);
    }

    #[Test]
    public function absent_implementation_body_is_unknown(): void
    {
        $vote = (new ThrowsExceptionVoter())->vote(
            $this->method('assertReady', 'void'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Unknown, $vote->state);
    }

    #[Test]
    public function unregistered_constraint_is_explicitly_unknown(): void
    {
        $vote = (new UnknownConstraintVoter())->vote(
            $this->standalone('bool'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Unknown, $vote->state);
        self::assertStringContainsString('no evidence voter is registered', $vote->evidence);
    }
}
