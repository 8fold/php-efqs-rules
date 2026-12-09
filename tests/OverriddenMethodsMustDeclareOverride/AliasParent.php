<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

// phpcs:disable EfqsPHPCS.Classes.ClassesShouldBeStandalone.Diagnostic -- fixture subject: the alias convention needs an extending parent
// @phpstan-ignore efqs.classesShouldBeStandalone (fixture subject: the alias convention needs an extending parent)
class AliasParent
{
    public function save(): void
    {
    }

    public function aliasSave(): void
    {
    }
}
