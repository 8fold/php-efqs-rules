<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants;

use Eightfold\EfqsContracts\Callables\StaticMethod;
use DateTime;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;
use Eightfold\EfqsRules\PHPStanRuleMust;

final class Compliant
{
    private const string RULE = PHPStanRule::class;

    private const string DATE = DateTime::class;

    private const string BASE = PHPStanRuleMust::class;

    private const string TEXT = 'not a class name';

    private const string MISSING = 'Eightfold\EfqsRules\NoSuchClass';

    #[StaticMethod]
    public static function dynamic(string $className): string
    {
        return $className;
    }

    /** @return list<string> */
    #[StaticMethod]
    public static function names(): array
    {
        return [self::RULE, self::DATE, self::BASE, self::TEXT, self::MISSING];
    }
}
