<?php

namespace App\Services\Moderation;

use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Copyright and Content Takedown Policy, section 4. After a valid notice, Dhanode staff block a public file:
 * it is moved to private storage (so no direct link works), its address shows a notice instead, the business is
 * told, and an AI asset made from it is marked blocked. It stays blocked for 21 days, or until a court order is
 * dealt with, and is restored only by a person.
 */
final class ContentTakedowns
{
    public const REASONS = ['copyright' => 'Copyright notice', 'court_order' => 'Court or government order', 'unlawful' => 'Unlawful content (Acceptable Use Policy)'];

    /** Folders of public storage that hold customer content (the same list the public media route serves). */
    public const FOLDERS = ['generated-assets', 'businesses', 'whatsapp', 'catalog-products', 'creative-collections', 'brand-ambassadors', 'marketplace', 'obd-audio'];

    public const BLOCK_DAYS = 21;

    /** A storage path from a pasted link (https://…/storage/generated-assets/x.png) or a plain path. Empty if not allowed. */
    public static function path(string $value): string
    {
        $value = trim($value);
        if (preg_match('~^https?://~i', $value)) {
            $value = (string) parse_url($value, PHP_URL_PATH);
        }
        $value = ltrim(rawurldecode($value), '/');
        $value = preg_replace('~^storage/~', '', $value) ?? '';
        $parts = explode('/', $value);
        if (! in_array($parts[0], self::FOLDERS, true) || count($parts) < 2) {
            return '';
        }
        foreach ($parts as $part) {
            if ($part === '' || str_starts_with($part, '.') || str_contains($part, '\\') || str_contains($part, "\0")) {
                return '';
            }
        }

        return $value;
    }

    public function active(string $path): ?object
    {
        return DB::table('content_takedowns')->where('path', $path)->whereNull('restored_at')->latest('id')->first();
    }

    /** @param array{link: string, reason: string, notice_reference: string, complainant?: ?string, notice_received_at?: ?string, note?: ?string} $data */
    public function block(array $data, int $adminId): object
    {
        $path = self::path($data['link']);
        if ($path === '') {
            throw ValidationException::withMessages(['link' => 'Paste the link or storage path of a customer file, for example /storage/generated-assets/…']);
        }
        if ($this->active($path)) {
            throw ValidationException::withMessages(['link' => 'This file is already blocked.']);
        }
        $public = Storage::disk('public');
        if (! $public->exists($path)) {
            throw ValidationException::withMessages(['link' => 'No file was found at this address.']);
        }
        $asset = DB::table('generated_assets')->where('file_path', $path)->orWhere('thumbnail_path', $path)->first(['id', 'business_id', 'status']);
        $publicId = (string) Str::ulid();
        $private = 'takedowns/'.$publicId.'/'.$path;
        Storage::disk('local')->writeStream($private, $public->readStream($path));
        $public->delete($path);

        $row = DB::transaction(function () use ($data, $adminId, $path, $asset, $publicId): object {
            $id = DB::table('content_takedowns')->insertGetId([
                'public_id' => $publicId, 'business_id' => $asset->business_id ?? $this->businessFromPath($path), 'path' => $path,
                'reason' => $data['reason'], 'notice_reference' => $data['notice_reference'], 'complainant' => $data['complainant'] ?? null,
                'notice_received_at' => filled($data['notice_received_at'] ?? null) ? Carbon::parse($data['notice_received_at']) : null, 'note' => $data['note'] ?? null,
                'generated_asset_id' => $asset->id ?? null, 'asset_status_before' => $asset->status ?? null,
                'blocked_by' => $adminId, 'blocked_at' => now(), 'review_after' => now()->addDays(self::BLOCK_DAYS), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($asset) {
                DB::table('generated_assets')->where('id', $asset->id)->update(['status' => 'blocked', 'updated_at' => now()]);
            }
            DB::table('audit_logs')->insert(['business_id' => $asset->business_id ?? null, 'user_id' => $adminId, 'event' => 'content.blocked', 'auditable_type' => 'content_takedown',
                'auditable_id' => (string) $id, 'new_values' => json_encode(['path' => $path, 'reason' => $data['reason'], 'notice' => $data['notice_reference']]), 'created_at' => now()]);

            return DB::table('content_takedowns')->find($id);
        });
        if ($row->business_id) {
            $this->tellBusiness((int) $row->business_id, $row);
        }

        return $row;
    }

    public function restore(object $takedown, int $adminId): void
    {
        abort_if($takedown->restored_at !== null, 409, 'This file is already restored.');
        $private = 'takedowns/'.$takedown->public_id.'/'.$takedown->path;
        if (Storage::disk('local')->exists($private)) {
            Storage::disk('public')->writeStream($takedown->path, Storage::disk('local')->readStream($private));
            Storage::disk('local')->delete($private);
        }
        DB::transaction(function () use ($takedown, $adminId): void {
            DB::table('content_takedowns')->where('id', $takedown->id)->update(['restored_by' => $adminId, 'restored_at' => now(), 'updated_at' => now()]);
            if ($takedown->generated_asset_id) {
                DB::table('generated_assets')->where('id', $takedown->generated_asset_id)->where('status', 'blocked')
                    ->update(['status' => $takedown->asset_status_before ?: 'ready', 'updated_at' => now()]);
            }
            DB::table('audit_logs')->insert(['business_id' => $takedown->business_id, 'user_id' => $adminId, 'event' => 'content.restored', 'auditable_type' => 'content_takedown',
                'auditable_id' => (string) $takedown->id, 'new_values' => json_encode(['path' => $takedown->path]), 'created_at' => now()]);
        });
    }

    /** Files under businesses/{id}/… belong to that business. */
    private function businessFromPath(string $path): ?int
    {
        return preg_match('~^businesses/(\d+)/~', $path, $match) && DB::table('businesses')->where('id', (int) $match[1])->exists() ? (int) $match[1] : null;
    }

    /** "We tell the user whose content was blocked, so that they can respond" (section 4). */
    private function tellBusiness(int $businessId, object $takedown): void
    {
        $owner = (int) DB::table('businesses')->where('id', $businessId)->value('owner_user_id');
        if (! $owner) {
            return;
        }
        rescue(fn () => MemberNotifier::send($owner, $businessId, 'content_blocked', [
            'title' => 'A file was blocked after a notice',
            'message' => 'We blocked '.basename($takedown->path).' after a '.Str::lower(self::REASONS[$takedown->reason] ?? 'notice').' (reference '.$takedown->notice_reference
                .'). If you have the right to use it, reply to '.config('legal.grievance_officer.email').' with proof. See our Copyright and Content Takedown Policy.',
            'category' => 'account', 'business_id' => DB::table('businesses')->where('id', $businessId)->value('public_id'),
            'route' => '/copyright-and-takedown-policy', 'action_label' => 'Read the policy',
        ]));
    }
}
