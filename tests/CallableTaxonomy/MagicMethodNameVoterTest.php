<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;
use Eightfold\EfqsRules\CallableTaxonomy\MagicMethodNameVoter;
use Eightfold\EfqsRules\Tests\CallableTaxonomy\VoterTestCase;
use PHPUnit\Framework\Attributes\Test;

#[SubclassRationale('PHPUnit test harness requires extending the voter test case base.')]
final class MagicMethodNameVoterTest extends VoterTestCase
{
    #[Test]
    public function matching_magic_method_is_yes(): void
    {
        $vote = (new MagicMethodNameVoter('__toString'))->vote(
            $this->method('__toString', 'string', []),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Yes, $vote->state);
    }

    #[Test]
    public function different_magic_method_is_no_and_recommends_match(): void
    {
        $vote = (new MagicMethodNameVoter('__toString'))->vote(
            $this->method('__get', 'string', []),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::No, $vote->state);
        self::assertSame(
            'Declare #[MagicGet] instead; the method name matches that taxonomy attribute.',
            $vote->recommendation,
        );
    }

    #[Test]
    public function standalone_function_is_no_and_recommends_standalone_type(): void
    {
        $vote = (new MagicMethodNameVoter('__toString'))->vote(
            $this->standalone('string'),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::No, $vote->state);
        self::assertSame(
            'Declare #[StandaloneFunction] instead; a standalone function cannot be a magic method.',
            $vote->recommendation,
        );
    }

    #[Test]
    public function absent_expected_name_is_unknown(): void
    {
        $vote = (new MagicMethodNameVoter(null))->vote(
            $this->method('__toString', 'string', []),
            $this->scope(),
            $this->constraint(),
        );

        self::assertSame(EvidenceState::Unknown, $vote->state);
    }
}
