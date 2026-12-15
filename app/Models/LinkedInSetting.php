<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;

class LinkedInSetting extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_settings';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'business_id', 'paused_by'];

    protected function casts(): array
    {
        return ['automation_paused' => 'boolean', 'utm_tracking' => 'boolean', 'paused_at' => 'datetime'];
    }

    public static function forBusiness(int $businessId): self
    {
        $settings = self::firstOrCreate(['business_id' => $businessId], [
            'timezone' => \Illuminate\Support\Facades\DB::table('businesses')->where('id', $businessId)->value('timezone') ?: 'Asia/Kolkata',
        ]);

        // A new row only knows the columns given above; read it back so database defaults (tracking on, 60-minute reminder) are set.
        return $settings->wasRecentlyCreated ? $settings->refresh() : $settings;
    }
}
