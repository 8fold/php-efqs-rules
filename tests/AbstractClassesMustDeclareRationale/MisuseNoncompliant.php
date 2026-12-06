<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;

// AbstractRationale is reserved for abstract extension points.
#[AbstractRationale('This concrete class is not an extension point.')]
class FrameworkExtensionPoint
{
}
