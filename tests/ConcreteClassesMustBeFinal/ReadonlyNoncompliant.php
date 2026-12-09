<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

// Readonly does not imply final; the named class still must be final.
readonly class ValueObject
{
}
