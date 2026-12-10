<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsgKingIntegration extends Model
{
    protected $table = 'msgking_integrations';

    protected $fillable = ['business_id', 'read_api_key_encrypted', 'reply_api_key_encrypted', 'webhook_secret_encrypted', 'allowed_waba_ids', 'status', 'last_verified_at', 'last_error', 'updated_by'];

    protected function casts(): array
    {
        return ['allowed_waba_ids' => 'array', 'last_verified_at' => 'datetime'];
    }

    public function readKey(): ?string
    {
        return $this->decryptValue($this->read_api_key_encrypted);
    }

    public function replyKey(): ?string
    {
        return $this->decryptValue($this->reply_api_key_encrypted) ?: $this->readKey();
    }

    public function webhookSecret(): ?string
    {
        return $this->decryptValue($this->webhook_secret_encrypted);
    }

    private function decryptValue(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        try {
            return decrypt($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
