<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/**
 * @param list<int> $values
 */
#[StandaloneFunction]
function compliantLoopHeaders(array $values): void
{
    foreach ($values as $value) {
        echo $value;
    }

    for ($index = 0; $index < count($values); ++$index) {
        echo $values[$index];
    }

    while (count($values) > 0) {
        break;
    }

    $callback = static function (array $items): array {
        return array_map(
            static fn (int $item): int => $item + 1,
            $items,
        );
    };

    foreach ($callback($values) as $value) {
        echo $value;
    }

    do {
        break;
    } while (
        false
    );

    // phpcs:ignore Generic.ControlStructures.InlineControlStructure.NotAllowed -- Unbraced parity case.
    do array_pop($values);
    while (
        count($values) > 0
    );
}
