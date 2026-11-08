<?php

declare(strict_types=1);

/** @return list<mixed> */
function noncompliantTernarySwitchMatch(
    bool $flag,
    int $value,
    string $status,
): array {
    // A full ternary directly in a switch subject combines two branchings.
    switch (($flag) ? 'ready' : 'waiting') {
        case 'ready':
            $switch = true;
            break;
        default:
            $switch = false;
    }

    // The shorthand ternary is also a ternary in a switch subject.
    switch (($status) ?: 'unknown') {
        case 'ready':
            $shortSwitch = true;
            break;
        default:
            $shortSwitch = false;
    }

    // Match subjects have the same readability boundary as switch subjects.
    $match = match (($flag) ? 'ready' : 'waiting') {
        'ready' => true,
        default => false,
    };

    $shortMatch = match (($status) ?: 'unknown') {
        'ready' => true,
        default => false,
    };

    // Nested ternaries are reported at each operator inside the subject.
    $nested = match (($flag) ? (($value > 0) ? 'high' : 'low') : 'off') {
        'high' => true,
        default => false,
    };

    return [
        $switch,
        $shortSwitch,
        $match,
        $shortMatch,
        $nested,
    ];
}
