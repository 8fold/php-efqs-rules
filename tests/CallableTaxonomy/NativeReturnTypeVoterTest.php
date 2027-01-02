<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\ReturnVoid;
use Eightfold\EfqsContracts\Rfc2119;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnType;
use Eightfold\EfqsRules\CallableTaxonomy\NativeReturnTypeVoter;
use Eightfold\EfqsRules\Tests\CallableTaxonomy\VoterTestCase;
use PHPUnit\Framework\Attributes\Test;

#[SubclassRationale('PHPUnit test harness requires extending the voter test case base.')]
final class NativeReturnTypeVoterTest extends VoterTestCase
{
    #[Test]
    public function matching_native_bool_is_yes(): void
    {
        $vote = (new NativeReturnTypeVoter(NativeReturnType::Bool))->vote(
            $this->standalone('bool'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Yes, $vote->state);
        self::assertSame('the native return type is `bool`', $vote->evidence);
    }

    #[Test]
    public function different_native_return_is_no(): void
    {
        $vote = (new NativeReturnTypeVoter(NativeReturnType::Bool))->vote(
            $this->standalone('string'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::No, $vote->state);
    }

    #[Test]
    public function absent_native_return_is_unknown(): void
    {
        $vote = (new NativeReturnTypeVoter(NativeReturnType::Bool))->vote(
            $this->standalone(),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Unknown, $vote->state);
        self::assertSame('the callable has no native return type', $vote->evidence);
    }

    #[Test]
    public function void_query_retains_command_recommendation_on_yes(): void
    {
        $constraint = $this->constraint(ReturnVoid::class, Query::class, Rfc2119::MUST_NOT);
        $vote = (new NativeReturnTypeVoter(NativeReturnType::Void))->vote(
            $this->method('collect', 'void', []),
            $this->scope(),
            $constraint,
        );

        self::assertSame(EvidenceState::Yes, $vote->state);
        self::assertSame(
            'Declare #[Command] instead; the callable returns void rather than a query result.',
            $vote->recommendation,
        );
    }

    #[Test]
    public function nonvoid_command_recommends_status_type_and_no_discard(): void
    {
        $vote = (new NativeReturnTypeVoter(NativeReturnType::Void))->vote(
            $this->method('run', 'int', []),
            $this->scope(),
            $this->constraint(ReturnVoid::class, Command::class),
        );

        self::assertSame(EvidenceState::No, $vote->state);
        self::assertSame(
            'Declare #[CommandWithStatus] with native #[NoDiscard]; '
                . 'the native `int` return provides a non-void status result.',
            $vote->recommendation,
        );
    }
}
