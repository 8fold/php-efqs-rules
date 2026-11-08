<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeFinal;

// Readonly does not imply final; the named class still must be final.
readonly class ValueObject
{
}
