<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/**
 * @return iterable<int>
 */
#[StandaloneFunction]
function namedLoopInputs(bool $continue): iterable
{
    $values = [4, 5, 6];
    foreach ($values as $value) {
        yield $value;
    }

    foreach (NAMED_LOOP_VALUES as $value) {
        yield $value;
    }

    $nested = [[7, 8], [9, 10]];
    foreach ($nested as $value) {
        yield from $value;
    }

    for ($index = 0; $index < count($values); ++$index) {
        yield $values[$index];
    }

    $condition = [1];
    while (count($condition) > 0) {
        array_pop($condition);
    }

    do {
        yield 0;
    } while ($continue);
}

const NAMED_LOOP_VALUES = [1, 2, 3];
