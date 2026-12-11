<?php

declare(strict_types=1);

function noncompliantControlStructureSpacing(array $values): void
{
    $value = $values[0] ?? null;
    // The attached comment and if structure need a blank line above the comment.
    if ($value !== null) {
        echo $value;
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
        echo $value;
    } catch (Throwable $error) {
        echo $error->getMessage();
    }
}
