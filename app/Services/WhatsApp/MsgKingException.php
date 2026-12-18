<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/**
 * WhatsApp Broadcast could not do what was asked: the service refused, did not answer, or the business is not set up.
 * The message is written for the business owner and never names the service. $status is the HTTP status the
 * mobile API answers with.
 */
class MsgKingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 502)
    {
        parent::__construct($message);
    }
}
