<?php

declare(strict_types=1);

function phpcsAnnotationRequiresBlankLine(array $values): void
{
    array_pop($values);
    // phpcs:ignore Some.Other.Sniff -- Unrelated annotations still require a blank line above the attached comment.
    foreach ($values as $item) {
        echo $item;
    }
}
