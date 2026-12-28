<?php

// phpcs:disable PSR1.Files.SideEffects -- This fixture intentionally exercises a file-level first control structure.
use RuntimeException;

if (isset($argv[1])) {
    echo 'first top-level statement';
}

/**
 * @param list<string> $values
 */
function compliantControlStructureSpacing(array $values): void
{
    $value = $values[0] ?? null;

    if ($value === 'special') {
        echo $value;
    } elseif ($value === null) {
        echo 'missing';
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
