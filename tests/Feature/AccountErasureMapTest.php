<?php

namespace Tests\Feature;

use App\Services\Privacy\AccountErasureService;
use App\Services\Privacy\ErasureMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guards the account-erasure list (ErasureMap) against the real database:
 * a new table or user column that nobody classified makes these tests fail.
 */
class AccountErasureMapTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIONS = [ErasureMap::DELETE, ErasureMap::ANONYMIZE, ErasureMap::KEEP, ErasureMap::NULLIFY];

    /** Columns that look like a user link by name but are not one. */
    private const NOT_USER_COLUMNS = ['branch_user.business_user_id', 'social_connections.provider_user_id', 'social_connections.alt_user_id', 'user_oauth_identities.provider_user_id'];

    public function test_every_table_with_a_business_id_is_in_the_map(): void
    {
        $map = ErasureMap::business();
        $missing = [];
        foreach ($this->tables() as $table) {
            if (Schema::hasColumn($table, 'business_id') && ! isset($map[$table])) {
                $missing[] = $table;
            }
        }

        $this->assertSame([], $missing, 'These tables have a business_id but are missing from ErasureMap::business(). '
            .'Decide what account deletion must do with them (delete / anonymize / keep) and add them: '.implode(', ', $missing));
    }

    public function test_every_table_is_classified_somewhere(): void
    {
        $known = array_merge(
            array_keys(ErasureMap::business()),
            array_map(fn (string $key) => explode('.', $key, 2)[0], array_keys(ErasureMap::user())),
            ErasureMap::platform(),
        );
        $missing = array_values(array_diff($this->tables(), $known));

        $this->assertSame([], $missing, 'These tables are not classified in ErasureMap (business, user or platform list): '.implode(', ', $missing));
    }

    public function test_every_column_that_points_at_a_user_is_in_the_map(): void
    {
        $map = ErasureMap::user();
        $missing = [];
        foreach ($this->tables() as $table) {
            if ($table === 'users') {
                continue;
            }
            $columns = [];
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'users') {
                    $columns[] = $foreignKey['columns'][0];
                }
            }
            // Newer tables have no foreign keys, so user links are also recognised by name.
            foreach (Schema::getColumnListing($table) as $column) {
                if (preg_match('/(^|_)user_id$|_by$|^assigned_(to|from)$|^reporting_manager_id$|^assigned_employee_id$|^tokenable_id$|^notifiable_id$/', $column)) {
                    $columns[] = $column;
                }
            }
            foreach (array_unique($columns) as $column) {
                $key = $table.'.'.$column;
                if (! isset($map[$key]) && ! in_array($key, self::NOT_USER_COLUMNS, true)) {
                    $missing[] = $key;
                }
            }
        }

        $this->assertSame([], $missing, 'These columns point at a user but are missing from ErasureMap::user(): '.implode(', ', $missing));
    }

    public function test_the_map_only_names_tables_columns_and_steps_that_exist(): void
    {
        $problems = [];
        $check = function (string $label, string $table, string $column, array $entry, array $map) use (&$problems): void {
            if (! in_array($entry['action'] ?? null, self::ACTIONS, true) || blank($entry['reason'] ?? null)) {
                $problems[] = "$label: needs a valid action and a reason";
            }
            if (! Schema::hasTable($table)) {
                $problems[] = "$label: table does not exist";

                return;
            }
            $columns = array_merge(
                isset($entry['handler']) ? [] : [$column],
                array_keys($entry['set'] ?? []), array_keys($entry['fill'] ?? []),
                $entry['json'] ?? [], $entry['text'] ?? [], $entry['paths'] ?? [],
                array_column($entry['files'] ?? [], 1), isset($entry['morph']) ? [$entry['morph']] : [],
            );
            foreach (array_unique($columns) as $name) {
                if (! Schema::hasColumn($table, $name)) {
                    $problems[] = "$label: column $name does not exist";
                }
            }
            if (isset($entry['via']) && ! isset($map[$entry['via']])) {
                $problems[] = "$label: via {$entry['via']} is not in the map";
            }
            foreach (['before', 'handler'] as $step) {
                if (isset($entry[$step]) && ! method_exists(AccountErasureService::class, $entry[$step])) {
                    $problems[] = "$label: step {$entry[$step]} does not exist";
                }
            }
            foreach (array_merge($entry['files'] ?? [], $entry['directories'] ?? []) as [$disk]) {
                if (! in_array($disk, ['local', 'public'], true)) {
                    $problems[] = "$label: unknown disk $disk";
                }
            }
        };

        $business = ErasureMap::business();
        foreach ($business as $table => $entry) {
            $check($table, $table, $entry['column'] ?? 'business_id', $entry, $business);
        }
        $user = ErasureMap::user();
        foreach ($user as $key => $entry) {
            [$table, $column] = explode('.', $key, 2);
            $check($key, $table, $column, $entry, $user);
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /**
     * Deleting a row that another table still points at with a "restrict" foreign key fails
     * on MySQL. So for every deleted table, each restricting child table must be deleted too,
     * and earlier in the list.
     */
    public function test_the_order_never_breaks_a_foreign_key(): void
    {
        $problems = [];
        $lists = [
            'business' => $this->positions(ErasureMap::business(), fn (string $key) => $key),
            'user' => $this->positions(ErasureMap::user(), fn (string $key) => explode('.', $key, 2)[0]),
        ];
        foreach ($lists as $name => $deleted) {
            foreach ($this->tables() as $child) {
                foreach (Schema::getForeignKeys($child) as $foreignKey) {
                    $parent = $foreignKey['foreign_table'];
                    $rule = strtolower((string) $foreignKey['on_delete']);
                    if ($child === $parent || ! isset($deleted[$parent]) || in_array($rule, ['cascade', 'set null'], true)) {
                        continue;
                    }
                    if (! isset($deleted[$child]) || $deleted[$child] > $deleted[$parent]) {
                        $problems[] = "$name list: $child.{$foreignKey['columns'][0]} restricts deleting $parent, so $child must be deleted before it";
                    }
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /** @return array<string, int> first position of every table the list deletes rows from */
    private function positions(array $map, callable $tableOf): array
    {
        $positions = [];
        $index = 0;
        foreach ($map as $key => $entry) {
            $index++;
            if ($entry['action'] === ErasureMap::DELETE) {
                $positions[$tableOf($key)] ??= $index;
            }
        }

        return $positions;
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_values(array_filter(
            array_column(Schema::getTables(), 'name'),
            fn (string $table) => ! str_starts_with($table, 'sqlite_'),
        ));
    }
}
