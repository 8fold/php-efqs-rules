<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\SubclassRationale;

// SubclassRationale requires an extends clause.
#[SubclassRationale('This standalone class is not a subclass.')] class StandaloneUser
{
}
