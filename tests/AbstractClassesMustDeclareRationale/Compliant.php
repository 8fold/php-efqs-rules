<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required by the framework.')]
abstract class ImportedRationale
{
}
