<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\NamedConstructor;
use Eightfold\EfqsContracts\Callables\Predicate;
use Eightfold\EfqsContracts\Rfc2119;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;

final readonly class EvidenceVote
{
    #[MagicConstruct]
    private function __construct(
        public EvidenceState $state,
        public string $evidence,
        public ?string $recommendation = null,
    ) {
    }

    #[NamedConstructor]
    public static function yes(string $evidence, ?string $recommendation = null): self
    {
        return new self(EvidenceState::Yes, $evidence, $recommendation);
    }

    #[NamedConstructor]
    public static function no(string $evidence, ?string $recommendation = null): self
    {
        return new self(EvidenceState::No, $evidence, $recommendation);
    }

    #[NamedConstructor]
    public static function unknown(string $evidence): self
    {
        return new self(EvidenceState::Unknown, $evidence);
    }

    #[Predicate]
    public function contradicts(Rfc2119 $level): bool
    {
        return match ($level) {
            Rfc2119::MUST => $this->state === EvidenceState::No,
            Rfc2119::MUST_NOT => $this->state === EvidenceState::Yes,
            default => false,
        };
    }
}
