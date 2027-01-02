<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/**
 * @param list<int> $values
 * @return list<int>
 */
#[StandaloneFunction]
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

    $callableBoundaries = static function (): void {
        $anonymousClass = new class {
            #[InstanceMethod]
            public function iterate(): void
            {
                while (random_int(0, 1) === 0) { // Anonymous-class method: the method boundary is nearest.
                    break;
                }
            }
        };

        #[StandaloneFunction]
        function nestedNamedFunction(): void
        {
            // Named function boundary is nearest; the enclosing closure is not the target.
            for ($index = 0; $index < random_int(0, 1); ++$index) {
                break;
            }
        }

        $anonymousClass->iterate();
    };

    $callableBoundaries();

    return [...$mapped, ...$filtered, ...$generator(), $namedFunctionLoop];
}
