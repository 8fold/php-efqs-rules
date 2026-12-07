<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

// An extending class without its rationale: the subclass MUST convention's
// subject; this advisory convention stays silent on it when that sibling
// is active.
class Admin extends ParentClass
{
}
