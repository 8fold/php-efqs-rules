<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects -- A file-level structure at end-of-file needs no following separator.
try {
    echo 'top-level work';
} finally {
    echo 'complete';
}
