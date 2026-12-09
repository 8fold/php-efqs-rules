<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\SubclassRationale as Rationale;

#[Rationale('Adds audit metadata to User.')]
final class AuditedUser extends User
{
}
