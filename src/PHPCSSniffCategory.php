<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

enum PHPCSSniffCategory: string
{
    case Classes = 'Classes';
    case ControlStructures = 'ControlStructures';
    case Files = 'Files';
    case Methods = 'Methods';
    case Operators = 'Operators';
}
