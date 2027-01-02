<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallableTaxonomy;

/** Native return identifiers with registered voters; not an exhaustive PHP type taxonomy. */
enum NativeReturnType: string
{
    case Bool = 'bool';
    case Void = 'void';
}
