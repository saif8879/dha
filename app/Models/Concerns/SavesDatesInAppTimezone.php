<?php

namespace App\Models\Concerns;

use App\Services\LinkedIn\LinkedInTime;

/**
 * Converts a date to the application time zone before it is written, so a time that was
 * worked out in a business's own zone is not saved with the wrong clock reading.
 */
trait SavesDatesInAppTimezone
{
    public function fromDateTime($value)
    {
        return parent::fromDateTime($value instanceof \DateTimeInterface ? LinkedInTime::db($value) : $value);
    }
}
