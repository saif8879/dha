<?php

namespace Tests\Feature;

use App\Services\Privacy\DataExportBuilder;
use App\Services\Privacy\ErasureMap;
use App\Services\Privacy\ExportMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guards the data-export list (ExportMap) against the real database: a new table that nobody
 * classified, or a listed column that could carry a secret, makes these tests fail.
 */
class DataExportMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_table_is_either_exported_or_excluded_with_a_reason(): void
    {
        $exported = array_column(array_merge(ExportMap::personal(), ExportMap::business(), ExportMap::businessSecurityLog()), 'table');
        $known = array_merge($exported, array_keys(ExportMap::excluded()), array_diff(ErasureMap::platform(), ['users']));
        $missing = array_values(array_diff($this->tables(), $known));

        $this->assertSame([], $missing, 'These tables are in no list of ExportMap. Decide whether a data export must contain them '
            .'(personal or business list) or not (excluded list, with the reason): '.implode(', ', $missing));
        $this->assertSame([], array_values(array_intersect($exported, array_keys(ExportMap::excluded()))), 'A table cannot be both exported and excluded.');
        foreach (ExportMap::excluded() as $table => $reason) {
            $this->assertNotSame('', trim($reason), "No reason given for leaving out $table.");
        }
    }

    public function test_every_entry_points_at_real_tables_and_columns(): void
    {
        foreach (array_merge(ExportMap::personal(), ExportMap::business(), ExportMap::businessSecurityLog()) as $path => $entry) {
            $this->assertStringEndsWith('.csv', $path);
            $this->assertNotSame('', trim($entry['about'] ?? ''), "$path has no description for the README.");
            $this->assertTrue(Schema::hasTable($entry['table']), "$path: table {$entry['table']} does not exist.");
            $columns = Schema::getColumnListing($entry['table']);
            $named = array_merge([$entry['column']], $entry['only'] ?? [], $entry['except'] ?? [], array_keys($entry['where'] ?? []), array_filter([$entry['morph'] ?? null, $entry['key'] ?? null]));
            $this->assertSame([], array_values(array_diff($named, $columns)), "$path names columns that {$entry['table']} does not have.");
            if (isset($entry['via'])) {
                $this->assertTrue(Schema::hasColumn($entry['via'][0], $entry['via'][1]) && Schema::hasColumn($entry['via'][0], 'id'), "$path: bad parent link.");
            }
            foreach ($entry['lookup'] ?? [] as $name => [$idColumn, $table, $column]) {
                $this->assertContains($idColumn, $columns, "$path: lookup $name uses a missing column.");
                $this->assertTrue(Schema::hasColumn($table, $column), "$path: lookup $name reads a missing column.");
            }
            // A table is only read safely in steps when it has the key column, or says it has none.
            if (! array_key_exists('key', $entry)) {
                $this->assertContains('id', $columns, "$path: {$entry['table']} has no id column; set 'key' => null.");
            }
        }
    }

    public function test_no_file_can_contain_a_secret_column(): void
    {
        $builder = new DataExportBuilder;
        $secretColumns = [
            'users' => ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'],
            'user_sessions' => ['token_id'], 'user_devices' => ['fcm_token'],
            'businesses' => ['pan_number_encrypted'], 'employee_invitations' => ['invitation_token_hash'],
            'feedback_requests' => ['token_hash'], 'whatsapp_accounts' => ['access_token_encrypted', 'webhook_secret_encrypted', 'settings', 'waba_id', 'phone_number_id'],
            'social_accounts' => ['access_token_encrypted', 'metadata'], 'integration_connections' => ['credentials_encrypted', 'settings'],
            'youtube_connections' => ['access_token', 'refresh_token'], 'webhook_endpoints' => ['secret_encrypted'],
            'youtube_posts' => ['upload_session'], 'whatsapp_messages' => ['provider_payload'], 'payments' => ['provider_payload'],
        ];
        foreach (array_merge(ExportMap::personal(), ExportMap::business(), ExportMap::businessSecurityLog()) as $path => $entry) {
            $columns = $builder->exportableColumns($entry);
            $this->assertNotSame([], $columns, "$path would be empty.");
            foreach ($columns as $column) {
                $this->assertFalse(ExportMap::isSecretName($column), "$path exports $column.");
            }
            $this->assertSame([], array_values(array_intersect($columns, $secretColumns[$entry['table']] ?? [])), "$path exports a secret column of {$entry['table']}.");
            foreach ($entry['lookup'] ?? [] as $name => [, , $column]) {
                $this->assertFalse(ExportMap::isSecretName($name) || ExportMap::isSecretName($column), "$path looks up a secret column.");
            }
        }
        // The tables that hold nothing but secrets are never read at all.
        foreach (['personal_access_tokens', 'api_refresh_tokens', 'otp_requests', 'social_oauth_states', 'ai_provider_credentials', 'msgking_integrations', 'api_idempotency_keys', 'whatsapp_webhook_events'] as $table) {
            $this->assertArrayHasKey($table, ExportMap::excluded());
        }
    }

    public function test_secret_name_rule_and_json_scrubbing(): void
    {
        foreach (['password', 'otp_hash', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'api_key', 'apikey', 'apiKey', 'access_token', 'refreshToken', 'credentials_encrypted', 'webhook_secret', 'client_secret', 'Authorization', 'otp', 'login_otp', 'private_key', 'code_verifier_encrypted', 'idempotency_key', 'upload_session', 'x-signature'] as $name) {
            $this->assertTrue(ExportMap::isSecretName($name), "$name must count as a secret.");
        }
        foreach (['name', 'email', 'mobile', 'text_body', 'prompt', 'is_pinned', 'description', 'option', 'training_session_id', 'field_key', 'notes'] as $name) {
            $this->assertFalse(ExportMap::isSecretName($name), "$name is not a secret.");
        }

        $clean = (new DataExportBuilder)->withoutSecretKeys([
            'theme' => 'dark', 'api_key' => 'x', 'provider' => ['name' => 'evolution', 'token' => 'x', 'deep' => [['secret' => 'x', 'label' => 'ok']]],
        ]);
        $this->assertSame(['theme' => 'dark', 'provider' => ['name' => 'evolution', 'deep' => [['label' => 'ok']]]], $clean);
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_values(array_filter(
            array_map(fn (array $table): string => $table['name'], Schema::getTables()),
            fn (string $table): bool => ! str_starts_with($table, 'sqlite_')
        ));
    }
}
