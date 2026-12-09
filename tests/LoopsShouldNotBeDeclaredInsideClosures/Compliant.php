<?php

declare(strict_types=1);

/**
 * @param list<int> $values
 * @return list<int>
 */
function compliantCallableIteration(array $values): array
{
    $namedFunctionLoop = 0;
    foreach ($values as $value) { // Named function body: only closure bodies are in scope.
        $namedFunctionLoop += $value;
    }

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

    return [...$mapped, ...$filtered, ...$generator(), $namedFunctionLoop];
}
