<?php

// phpcs:ignoreFile -- Shared fixture intentionally contains multiple violations.

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

// Concrete classes must be final.
// phpcs:ignore -- Shared fixture contains multiple violations.
class User
{
}

// Concrete classes must not extend another class.
// phpcs:ignore -- Shared fixture contains multiple violations.
final class Admin extends User
{
}

// A class can violate both halves of the composite convention.
// phpcs:ignore -- Shared fixture contains multiple violations.
class Guest extends User
{
}
