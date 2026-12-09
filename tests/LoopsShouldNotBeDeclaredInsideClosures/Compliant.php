<?php

declare(strict_types=1);

/**
 * @param list<int> $values
 */
function compliantCallableIteration(array $values): array
{
    $mapped = array_map(
        static fn (int $value): int => $value * 2,
        $values,
    );

    $filtered = array_filter(
        $values,
        static fn (int $value): bool => $value > 0,
    );

    $generator = static function () use ($values): iterable {
        foreach ($values as $value) { // Generator closure: yield makes the statement loop necessary.
            yield $value;
        }
    };

    return [...$mapped, ...$filtered, ...$generator()];
}
