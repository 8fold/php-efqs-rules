<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

// Abstract classes are outside this convention, with or without extends:
// their rationale is the abstract convention's concern.
abstract class AbstractUser extends User
{
}
