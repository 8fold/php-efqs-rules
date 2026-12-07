<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

// phpcs:disable EfqsPHPCS.Classes.ClassesShouldBeStandalone.Diagnostic -- fixture subject: the override convention needs concrete parents
// @phpstan-ignore efqs.classesShouldBeStandalone (fixture subject: the override convention needs concrete parents)
class ConcreteParent
{
    public function save(): void
    {
    }

    protected function protectedSave(): void
    {
    }

    public function __construct()
    {
    }
}
