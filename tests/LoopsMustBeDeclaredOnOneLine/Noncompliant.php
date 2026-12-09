<?php

declare(strict_types=1);

function noncompliantLoopHeaders(array $values): void
{
    // The foreach header opens on this line and closes below.
    foreach (
        $values as $value
    ) {
        echo $value;
    }

    // The for header is wrapped across its control expressions.
    for (
        $index = 0;
        $index < count($values);
        ++$index
    ) {
        echo $values[$index];
    }

    // The while header condition is wrapped across lines.
    while (
        count($values) > 0
    ) {
        break;
    }

    // A multiline call still violates the header shape rule.
    foreach (
        transform(
            $values,
        ) as $value
    ) {
        echo $value;
    }

    // Parentheses around a multiline expression do not hide the span.
    foreach (
        (
            $values
        ) as $value
    ) {
        echo $value;
    }
}
