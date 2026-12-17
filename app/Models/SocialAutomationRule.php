<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Keyword automation: when a message or comment matches, send the approved answer (and create a lead). */
class SocialAutomationRule extends Model
{
    public const TRIGGERS = ['dm_keyword', 'comment_keyword'];

    public const ACTIONS = ['reply', 'ai_reply', 'private_reply', 'escalate'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['keywords' => 'array', 'create_lead' => 'boolean', 'is_active' => 'boolean'];
    }

    public function matches(?string $text): bool
    {
        $text = mb_strtolower(trim((string) $text));
        if ($text === '') {
            return false;
        }
        foreach ((array) $this->keywords as $keyword) {
            $keyword = mb_strtolower(trim((string) $keyword));
            if ($keyword === '') {
                continue;
            }
            if ($this->match_type === 'exact' ? $text === $keyword : preg_match('/(^|[^\p{L}\p{N}])'.preg_quote($keyword, '/').'($|[^\p{L}\p{N}])/u', $text)) {
                return true;
            }
        }

        return false;
    }
}
