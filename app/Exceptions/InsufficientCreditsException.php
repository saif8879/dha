<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use RuntimeException;

class InsufficientCreditsException extends RuntimeException
{
    public function __construct(public readonly int $balance, public readonly int $required)
    {
        parent::__construct('You have low credits. Please add credits.');
    }

    public function render()
    {
        return ApiResponse::error($this->getMessage(), 'LOW_CREDITS', 402, [
            'balance' => $this->balance,
            'required_credits' => $this->required,
        ]);
    }
}
