<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/**
 * @param list<int> $values
 * @return iterable<int>
 */
#[StandaloneFunction]
function compliantFlatLoops(array $values): iterable
{
    foreach ($values as $value) {
        yield $value;
    }

    for ($index = 0; $index < count($values); ++$index) {
        yield $values[$index];
    }
}

/**
 * @param list<int> $values
 * @return iterable<int>
 */
#[StandaloneFunction]
function compliantDelegatedLoops(array $values): iterable
{
    foreach ($values as $value) {
        yield from valuesFor($value, $values);
    }
}

/**
 * @param list<int> $values
 * @return iterable<int>
 */
#[StandaloneFunction]
function valuesFor(int $value, array $values): iterable
{
    foreach ($values as $other) {
        yield $value + $other;
    }
}

/**
 * @param list<int> $values
 */
#[StandaloneFunction]
function compliantCallableBoundary(array $values): int
{
    $callbacks = [];
    foreach ($values as $value) {
        if ($value < 0) {
            continue;
        }

        $callbacks[] = static function () use ($values): iterable {
            foreach ($values as $other) {
                if ($other === 0) {
                    continue;
                }

                yield $other;
            }
        };
    }

    return count($values) + count($callbacks);
}
