<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeFinal;

// Abstract classes are exempt because abstract final is a language contradiction.
abstract class AbstractUser
{
}
