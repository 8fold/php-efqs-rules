<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

// This class violates both halves of the composite convention.
class Guest extends User
{
}
