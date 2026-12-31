<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Attribute;
use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\SubclassRationale;

// A consumer attribute that extends the Method chain satisfies the convention through IS_INSTANCEOF.
#[SubclassRationale('Declares a consumer taxonomy marker that extends the Method chain.')]
#[Attribute(Attribute::TARGET_METHOD)]
final class ConsumerMethodMarker extends Method
{
}
