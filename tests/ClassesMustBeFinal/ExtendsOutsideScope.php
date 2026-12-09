<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeFinal;

use Eightfold\EfqsContracts\SubclassRationale;
use ArrayObject;

// Outside the ClassesMustBeFinal scope: extending classes are not evaluated for finality,
// even when they are not final.
/** @extends ArrayObject<int, string> */
#[SubclassRationale('Test fixture for a concrete class with inheritance.')]
class Child extends ArrayObject
{
}
