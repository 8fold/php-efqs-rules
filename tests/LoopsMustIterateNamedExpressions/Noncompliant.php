<?php

declare(strict_types=1);

/**
 * @return iterable<int>
 */
function noncompliantNamedLoopExpressions(): iterable
{
    foreach ([1, 2, 3] as $value) { // Direct array iterable: the collection is unnamed.
        yield $value;
    }

    while ([4, 5]) { // Direct array condition: the loop header builds its input.
        break;
    }

    for ([6, 7]; false; ++$index) { // Direct array initializer: the loop header builds its input.
        break;
    }

    foreach ($named = [[8, 9]] as $value) { // Nested arrays inside a named assignment are out of scope.
        yield $value;
    }

    for ($index = 0; $index < count([[10, 11]]); ++$index) { // Nested literal is not direct.
        yield $index;
    }

    do {
        foreach ([12, 13] as $value) { // Loop-body literals and do-while are out of scope.
            yield $value;
        }
    } while (false);
}
