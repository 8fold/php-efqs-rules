<?php

declare(strict_types=1);

$start = true;
$stop = true;
$ready = true;
$authorized = true;
$admin = true;

// Three operands on one line must be split.
if ($start !== false and $stop !== false and $stop !== null) {
}

// A continuation line still needs one operand per line.
if (
    $start !== false
    and $stop !== false and $stop !== null
) {
}

// Mixed logical spellings still form one top-level chain.
if ($ready && $authorized || $admin) {
}

// An elseif condition follows the same three-operand rule.
if ($ready) {
} elseif ($ready && $authorized || $admin) {
}
