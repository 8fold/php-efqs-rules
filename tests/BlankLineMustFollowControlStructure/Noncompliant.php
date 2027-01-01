<?php

declare(strict_types=1);

function noncompliantFollowSpacing(array $values): void
{
    $value = $values[0] ?? null;
    // The completed if chain needs a blank line after its final closing brace.
    if ($value !== null) {
        echo $value;
    } elseif ($value === 'missing') {
        echo 'missing';
    } else {
        echo 'none';
    }
    $value = 'if';
    // The completed foreach needs a blank line before the next assignment.
    foreach ($values as $item) {
        echo $item;
    }
    $value = 'foreach';
    // The completed for needs a blank line before the next assignment.
    for ($index = 0; $index < count($values); ++$index) {
        echo $values[$index];
    }
    $value = 'for';
    // The completed while needs a blank line before the next assignment.
    while (count($values) > 0) {
        break;
    }
    $value = 'while';
    // The completed do...while needs a blank line after its terminating semicolon.
    do {
        array_pop($values);
    } while (count($values) > 0);
    $value = 'do';
    // The completed switch needs a blank line before the next assignment.
    switch ($value) {
        case null:
            break;
        default:
            echo $value;
    }
    $value = 'switch';
    // The completed try...catch...finally needs a blank line after the finally block.
    try {
        echo $value;
    } catch (Throwable $error) {
        echo $error->getMessage();
    } finally {
        echo 'finished';
    }
    $value = 'try';
    // The unbraced do...while ends at its while semicolon and needs a blank line after it.
    do array_pop($values);
    while (count($values) > 0);
    $value = 'unbraced-do';
    // The unbraced if ends at its body semicolon and needs a blank line after it.
    if ($value === null)
        $value = 'unbraced-if';
    $value = 'after-unbraced-if';
    if ($value === null) {
        echo $value;
    }
    // This comment belongs to the next assignment and needs a blank line above it.
    $value = 'comment';
    // A statement on the closing-brace line also lacks the required separation.
    if ($value === null) { echo $value; } $value = 'same-line';
}
