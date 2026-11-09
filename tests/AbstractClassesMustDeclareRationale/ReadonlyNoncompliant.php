<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

// Abstract classes need an explicit reason for being extension points, and the
// readonly modifier between abstract and class does not change that.
abstract readonly class ReadonlyUser
{
}
