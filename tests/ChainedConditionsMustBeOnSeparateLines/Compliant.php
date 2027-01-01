<?php

declare(strict_types=1);

$age = random_int(0, 100);
$hasAccess = random_int(0, 1) === 1;
$start = random_int(0, 1) === 1;
$stop = (random_int(0, 1) === 1) ? null : random_int(0, 1) === 1;
$ready = random_int(0, 1) === 1;
$authorized = random_int(0, 1) === 1;
$admin = random_int(0, 1) === 1;

if ($age >= 18 && $hasAccess) {
}

if (
    $age >= 18
    && $hasAccess
) {
}

if (
    $start !== false
    and $stop !== false
    and $stop !== null
) {
}

if (($ready && $authorized) || $admin) {
}

// Punctuation operators lead their own continuation lines just like keyword operators.
if (
    $start !== false
    && $stop !== false
    && $stop !== null
) {
}

// A multiline parenthesized subgroup counts as one operand on the shared boundary.
if (
    $ready
    || (
        $authorized
        && $admin
    )
    || $start
) {
}
