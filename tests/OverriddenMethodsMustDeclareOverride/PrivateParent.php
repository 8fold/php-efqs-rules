<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

// phpcs:disable EfqsPHPCS.Classes.ClassesShouldBeStandalone.Diagnostic -- fixture subject: the override convention needs concrete parents
// @phpstan-ignore efqs.classesShouldBeStandalone (fixture subject: the override convention needs concrete parents)
class PrivateParent
{
    private function hidden(): void
    {
    }

    public function callHidden(): void
    {
        $this->hidden();
    }
}
