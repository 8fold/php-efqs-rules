<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

enum PHPCSSniffCategory: string
{
    case Files = 'Files';
    case Operators = 'Operators';
}
