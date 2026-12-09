<?php

declare(strict_types=1);

/**
 * @param list<int> $values
 */
function noncompliantLoopsInsideClosures(array $values): void
{
    $callback = static function () use ($values): void {
        foreach ($values as $value) { // Literal foreach in a non-generator closure is the target.
            echo $value;
        }

        for ($index = 0; $index < count($values); ++$index) { // Literal for in a closure is the target.
            echo $values[$index];
        }

        while ($values !== []) { // Literal while in a closure is the target.
            break;
        }

        do { // Literal do...while in a closure is the target.
            break;
        } while (false);
    };

    $standalone = function () use ($values): void {
        foreach ($values as $value) { // A standalone closure still declares a literal loop.
            echo $value;
        }
    };

    $generatorWithInnerClosure = static function (): iterable {
        $inner = static function (): void {
            foreach ([] as $value) { // Inner non-generator closure remains the nearest boundary.
                echo $value;
            }
        };

        yield from $inner();
    };

    $callback();
    $standalone();
    $generatorWithInnerClosure();
}
