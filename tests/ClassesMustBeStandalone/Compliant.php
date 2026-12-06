<?php

// phpcs:ignoreFile -- Shared fixture intentionally contains multiple language forms.

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale;

final class FinalUser
{
}

// phpcs:ignore -- Shared fixture contains multiple language forms.
#[AbstractRationale('extension point')]
abstract class AbstractUser
{
    /** @var string */
    protected string $reason = 'extension point';
}

// phpcs:ignore -- Shared fixture contains multiple language forms.
interface UserContract
{
}

// phpcs:ignore -- Shared fixture contains multiple language forms.
trait UserTrait
{
}

// phpcs:ignore -- Shared fixture contains multiple language forms.
enum UserStatus
{
    case Active;
}

use Attribute;

#[Attribute]
class UserAttribute
{
}
