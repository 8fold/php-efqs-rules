<?php

declare(strict_types=1);

use RuntimeException;

/**
 * @param list<string> $values
 */
function compliantControlStructureSpacing(array $values): void
{
    $value = $values[0] ?? null;

    if ($value !== null) {
        echo $value;
    } else {
        echo 'none';
    }

    foreach ($values as $item) {
        echo $item;
    }

    for ($index = 0; $index < count($values); ++$index) {
        echo $values[$index];
    }

    while (count($values) > 0) {
        break;
    }

    do {
        array_pop($values);
    } while (count($values) > 0);

    switch ($value) {
        case null:
            break;
        default:
            echo $value;
    }

    try {
        if ($value === null) {
            throw new RuntimeException('missing value');
        }
        echo $value;
    } catch (Throwable $error) {
        echo $error->getMessage();
    } finally {
        echo 'finished';
    }

    $result = match ($value) {
        null => 'none',
        default => 'value',
    };
    echo $result;
}
