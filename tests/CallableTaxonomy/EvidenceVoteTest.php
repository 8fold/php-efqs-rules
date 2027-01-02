<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\Rfc2119;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceVote;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class EvidenceVoteTest extends TestCase
{
    #[Test]
    public function only_must_with_no_and_must_not_with_yes_contradict(): void
    {
        $votes = [
            'yes' => EvidenceVote::yes('verified'),
            'no' => EvidenceVote::no('contradicted'),
            'unknown' => EvidenceVote::unknown('unmeasured'),
        ];
        $cases = [
            [Rfc2119::MUST, 'yes', false],
            [Rfc2119::MUST, 'no', true],
            [Rfc2119::MUST, 'unknown', false],
            [Rfc2119::MUST_NOT, 'yes', true],
            [Rfc2119::MUST_NOT, 'no', false],
            [Rfc2119::MUST_NOT, 'unknown', false],
            [Rfc2119::SHOULD, 'yes', false],
            [Rfc2119::SHOULD, 'no', false],
            [Rfc2119::SHOULD, 'unknown', false],
            [Rfc2119::SHOULD_NOT, 'yes', false],
            [Rfc2119::SHOULD_NOT, 'no', false],
            [Rfc2119::SHOULD_NOT, 'unknown', false],
            [Rfc2119::MUST_SPL, 'yes', false],
            [Rfc2119::MUST_SPL, 'no', false],
            [Rfc2119::MUST_SPL, 'unknown', false],
            [Rfc2119::MUST_NOT_SPL, 'yes', false],
            [Rfc2119::MUST_NOT_SPL, 'no', false],
            [Rfc2119::MUST_NOT_SPL, 'unknown', false],
        ];

        foreach ($cases as [$level, $state, $expected]) {
            self::assertSame(
                $expected,
                $votes[$state]->contradicts($level),
                $state . ' contradicts ' . $level->value,
            );
        }
    }
}
