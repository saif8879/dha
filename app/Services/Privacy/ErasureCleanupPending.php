<?php

namespace App\Services\Privacy;

use RuntimeException;

/** The database part of an erasure is done, but files or provider sessions are still to be removed. */
final class ErasureCleanupPending extends RuntimeException
{
    public function __construct(public readonly int $left)
    {
        parent::__construct('The account data is erased, but '.$left.' file or provider cleanup step(s) are not finished. They are retried on the next run.');
    }
}
