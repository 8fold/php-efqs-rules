<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;

// A readonly abstract class decorated with the rationale is compliant.
#[AbstractRationale('Required by the framework.')]
abstract readonly class ReadonlyImportedRationale
{
}
