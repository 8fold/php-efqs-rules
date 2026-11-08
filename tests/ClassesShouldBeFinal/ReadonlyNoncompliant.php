<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

// Readonly does not imply final; the named class should still be final.
readonly class ValueObject
{
}
