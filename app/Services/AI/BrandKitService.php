<?php

namespace App\Services\AI;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Saves a business's own brand kits. The AI image generator reads the default one. */
class BrandKitService
{
    public function find(int $businessId, int|string $id): object
    {
        $kit = DB::table('brand_kits')->where('business_id', $businessId)->where('id', (int) $id)->first();
        abort_unless($kit, 404, 'Brand kit not found.');

        return $kit;
    }

    /** Saved rules as text, one rule on each line. */
    public function rulesText(?object $kit): string
    {
        $rules = json_decode((string) ($kit->brand_rules ?? ''), true);
        if (is_string($rules)) {
            return $rules;
        }

        return collect((array) $rules)->map(fn ($value, $key) => (is_int($key) ? '' : "$key: ").(is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode("\n");
    }

    public function save(Request $request, int $businessId, ?object $kit): void
    {
        $colour = ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'primary_color' => $colour, 'secondary_color' => $colour, 'accent_color' => $colour,
            'font_heading' => ['nullable', 'string', 'max:100'], 'font_body' => ['nullable', 'string', 'max:100'],
            'tone_of_voice' => ['nullable', 'string', 'max:500'], 'brand_rules' => ['nullable', 'string', 'max:5000'],
            'is_default' => ['nullable', 'boolean'],
        ], ['*.regex' => 'Enter a colour like #1A2B3C.'], ['logo_file' => 'logo']);
        $rules = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['brand_rules'] ?? '')))));
        $values = ['name' => $data['name'], 'brand_rules' => $rules ? json_encode($rules, JSON_UNESCAPED_UNICODE) : null, 'updated_at' => now()];
        foreach (['primary_color', 'secondary_color', 'accent_color', 'font_heading', 'font_body', 'tone_of_voice'] as $field) {
            $values[$field] = $data[$field] ?? null;
        }
        if ($request->hasFile('logo_file')) {
            $publicId = DB::table('businesses')->where('id', $businessId)->value('public_id');
            $path = $request->file('logo_file')->store("businesses/{$publicId}/brand-kits/logos", 'public');
            abort_unless($path, 500, 'Could not save the logo.');
            $values['logo_path'] = '/storage/'.$path;
        }
        DB::transaction(function () use ($request, $businessId, $kit, $values): void {
            // Lock the business so two saves cannot leave two default kits.
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->value('id');
            $hasOtherDefault = DB::table('brand_kits')->where('business_id', $businessId)->where('is_default', '1')->when($kit, fn ($q) => $q->where('id', '!=', $kit->id))->exists();
            // One kit is always the default: the first one, until another is chosen.
            $values['is_default'] = $request->boolean('is_default') || ! $hasOtherDefault ? '1' : '0';
            if ($kit) {
                DB::table('brand_kits')->where('id', $kit->id)->where('business_id', $businessId)->update($values);
                $id = $kit->id;
            } else {
                $id = DB::table('brand_kits')->insertGetId($values + ['business_id' => $businessId, 'created_at' => now()]);
            }
            if ($values['is_default'] === '1') {
                DB::table('brand_kits')->where('business_id', $businessId)->where('id', '!=', $id)->update(['is_default' => '0']);
            }
        });
    }
}
