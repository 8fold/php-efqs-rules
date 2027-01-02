<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use RuntimeException;

#[StandaloneFunction]
function followCompliantIfChain(?string $state): void
{
    if ($state === 'ready') {
        echo 'ready';
    } elseif ($state === null) {
        echo 'empty';
    } else {
        echo $state;
    }

    echo 'next statement';
}

/** @param list<string> $items */
#[StandaloneFunction]
function followCompliantLoops(array $items): void
{
    foreach ($items as $item) {
        echo $item;
    }



    for ($index = 0; $index < count($items); ++$index) {
        echo $items[$index];
    }

    while (count($items) > 0) {
        break;
    }

    do {
        array_pop($items);
    } while (count($items) > 0);

    // The separator belongs before this following statement's comment.
    echo 'loops complete';
}

#[StandaloneFunction]
function followCompliantSwitchAndTry(?string $state): void
{
    switch ($state) {
        case null:
            break;
        default:
            echo $state;
    }

    try {
        if ($state === null) {
            throw new RuntimeException('empty state');
        }

        echo $state;
    } catch (Throwable $error) {
        echo $error->getMessage();
    } finally {
        echo 'cleanup';
    }

    $label = match ($state) {
        null => 'empty',
        default => 'present',
    };
    echo $label;
    while ($state === 'again') {
        break;
    }
}
