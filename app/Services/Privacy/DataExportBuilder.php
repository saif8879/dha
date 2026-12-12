<?php

namespace App\Services\Privacy;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Writes the ZIP of a data export: one CSV per table from ExportMap, a README.txt and a
 * manifest.json. Tables are read in steps of 1,000 rows and written straight to disk, so
 * memory use stays flat however large a business is.
 */
class DataExportBuilder
{
    private const STEP = 1000;

    /** @var array<string, list<string>> */
    private array $columns = [];

    /** @var array<string, array<string, string|null>> */
    private array $lookups = [];

    private int $fileNumber = 0;

    /**
     * @param  list<object>  $businesses  rows of the businesses the user owns
     * @param  string  $workDir  an empty private folder; the caller removes it afterwards
     * @return string path of the finished ZIP inside $workDir
     */
    public function build(User $user, array $businesses, string $workDir, bool $includeSecurityLog = false): string
    {
        $zipPath = $workDir.'/export.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The export archive could not be created.');
        }

        try {
            $files = [];
            foreach (ExportMap::personal() as $path => $entry) {
                $files[] = $this->addTable($zip, $workDir, $path, $entry, (int) $user->id);
            }
            $folders = [];
            foreach ($businesses as $business) {
                $folder = 'business-'.$business->public_id;
                $folders[$folder] = (string) $business->name;
                $entries = ExportMap::business() + ($includeSecurityLog ? ExportMap::businessSecurityLog() : []);
                foreach ($entries as $path => $entry) {
                    $files[] = $this->addTable($zip, $workDir, $folder.'/'.$path, $entry, (int) $business->id);
                }
            }
            $files = array_values(array_filter($files));

            $zip->addFromString('manifest.json', json_encode([
                'generated_at' => now()->toIso8601String(),
                'scope' => $businesses ? 'personal_and_business' : 'personal',
                'businesses' => $folders,
                'files' => $files,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $zip->addFromString('README.txt', $this->readme($folders, $files));
        } catch (\Throwable $error) {
            // Drop what was collected so far; the caller removes the work folder.
            $zip->unchangeAll();
            $zip->close();
            throw $error;
        }

        if ($zip->close() !== true || ! is_file($zipPath)) {
            throw new RuntimeException('The export archive could not be written.');
        }

        return $zipPath;
    }

    /**
     * The columns of a table that may be written, after "only"/"except" and the secret-name
     * rule. Public so the map test can check every file against the real database.
     *
     * @return list<string>
     */
    public function exportableColumns(array $entry): array
    {
        $columns = $this->tableColumns($entry['table']);
        if (isset($entry['only'])) {
            $columns = array_values(array_intersect($entry['only'], $columns));
        }
        $columns = array_diff($columns, $entry['except'] ?? []);

        return array_values(array_filter($columns, fn (string $column): bool => ! ExportMap::isSecretName($column)));
    }

    /** Removes every key with a secret-looking name from a decoded JSON value, at any depth. */
    public function withoutSecretKeys(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && ExportMap::isSecretName($key)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->withoutSecretKeys($value) : $value;
        }

        return $clean;
    }

    /** @return array{path: string, table: string, rows: int, truncated: bool, about: string}|null null when there is nothing to write */
    private function addTable(ZipArchive $zip, string $workDir, string $path, array $entry, int $ownerId): ?array
    {
        $table = $entry['table'];
        if (! Schema::hasTable($table) || ! in_array($entry['column'], $this->tableColumns($table), true)) {
            return null;
        }
        $columns = $this->exportableColumns($entry);
        if ($columns === []) {
            return null;
        }
        $lookups = [];
        foreach ($entry['lookup'] ?? [] as $name => $lookup) {
            // The same secret-name rule applies to looked-up values.
            if (! ExportMap::isSecretName($name) && ! ExportMap::isSecretName($lookup[2]) && Schema::hasColumn($lookup[1], $lookup[2])) {
                $lookups[$name] = $lookup;
            }
        }

        $query = $this->query($entry, $ownerId);
        $total = (clone $query)->count();
        if ($total === 0) {
            return null;
        }

        $temp = $workDir.'/'.(++$this->fileNumber).'.csv';
        $handle = fopen($temp, 'wb');
        if ($handle === false) {
            throw new RuntimeException('A file of the export could not be written.');
        }
        $rows = 0;
        $limit = max(1, (int) config('privacy.export_max_rows_per_file', 500000));
        $truncated = $total > $limit;
        try {
            $this->writeLine($handle, array_merge($columns, array_keys($lookups)));
            $write = function (iterable $batch) use ($handle, $columns, $lookups, &$rows): void {
                foreach ($batch as $row) {
                    $row = (array) $row;
                    $line = [];
                    foreach ($columns as $column) {
                        $line[] = $this->cell($row[$column] ?? null);
                    }
                    foreach ($lookups as [$idColumn, $lookupTable, $lookupColumn]) {
                        $line[] = $this->cell($this->lookup($lookupTable, $lookupColumn, $row[$idColumn] ?? null));
                    }
                    $this->writeLine($handle, $line);
                    $rows++;
                }
            };

            $key = array_key_exists('key', $entry) ? $entry['key'] : 'id';
            if ($key !== null && in_array($key, $this->tableColumns($table), true)) {
                $this->readByKey($query, $table, $key, $columns, $lookups, $total, $limit, $write);
            } else {
                $this->readByPage($query, $table, $columns, $lookups, $limit, $write);
            }
        } finally {
            fclose($handle);
        }

        if (! $zip->addFile($temp, $path)) {
            throw new RuntimeException('A file could not be added to the export archive.');
        }

        return ['path' => $path, 'table' => $table, 'rows' => $rows, 'truncated' => $truncated, 'about' => (string) $entry['about']];
    }

    private function query(array $entry, int $ownerId): Builder
    {
        $table = $entry['table'];
        $query = DB::table($table);
        $column = $table.'.'.$entry['column'];

        if (isset($entry['via'])) {
            [$parent, $parentColumn] = $entry['via'];
            $query->whereIn($column, DB::table($parent)->where($parentColumn, $ownerId)->select('id'));
        } elseif (isset($entry['morph'])) {
            // Polymorphic link: the id column may be text, so compare as text.
            $query->where($table.'.'.$entry['morph'], (new User)->getMorphClass())->where($column, (string) $ownerId);
        } else {
            $query->where($column, $ownerId);
        }
        foreach ($entry['where'] ?? [] as $whereColumn => $value) {
            $query->where($table.'.'.$whereColumn, $value);
        }

        return $query;
    }

    /** Steps through a table by its key ("id > last seen"), which stays fast on very large tables. */
    private function readByKey(Builder $query, string $table, string $key, array $columns, array $lookups, int $total, int $limit, callable $write): void
    {
        $select = $this->selectColumns($table, $columns, $lookups, [$key]);
        $last = null;
        if ($total > $limit) {
            // Too many rows: keep the newest $limit and start right after the row before them.
            $last = (clone $query)->orderByDesc($table.'.'.$key)->skip($limit)->limit(1)->value($table.'.'.$key);
        }
        do {
            $batch = (clone $query)
                ->when($last !== null, fn (Builder $q) => $q->where($table.'.'.$key, '>', $last))
                ->orderBy($table.'.'.$key)->limit(self::STEP)->get($select);
            if ($batch->isEmpty()) {
                break;
            }
            $write($batch);
            $last = $batch->last()->{$key};
        } while ($batch->count() === self::STEP);
    }

    /** For small link tables without an id column. */
    private function readByPage(Builder $query, string $table, array $columns, array $lookups, int $limit, callable $write): void
    {
        $select = $this->selectColumns($table, $columns, $lookups, []);
        foreach ($this->tableColumns($table) as $column) {
            $query->orderBy($table.'.'.$column);
        }
        for ($offset = 0; $offset < $limit; $offset += self::STEP) {
            $batch = (clone $query)->skip($offset)->limit(min(self::STEP, $limit - $offset))->get($select);
            $write($batch);
            if ($batch->count() < self::STEP) {
                break;
            }
        }
    }

    /** @return list<string> */
    private function selectColumns(string $table, array $columns, array $lookups, array $extra): array
    {
        $names = array_merge($columns, array_map(fn (array $lookup): string => $lookup[0], array_values($lookups)), $extra);

        return array_map(fn (string $column): string => $table.'.'.$column, array_values(array_unique($names)));
    }

    private function lookup(string $table, string $column, mixed $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }
        $cache = $table.'.'.$column;
        if (count($this->lookups[$cache] ?? []) > 5000) {
            $this->lookups[$cache] = [];
        }
        if (! array_key_exists((string) $id, $this->lookups[$cache] ?? [])) {
            $value = DB::table($table)->where('id', $id)->value($column);
            $this->lookups[$cache][(string) $id] = $value === null ? null : (string) $value;
        }

        return $this->lookups[$cache][(string) $id];
    }

    /** @return list<string> */
    private function tableColumns(string $table): array
    {
        return $this->columns[$table] ??= Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        $value = (string) $value;
        if ($value === '') {
            return '';
        }
        // JSON values: drop keys that could carry a secret (for example a provider key inside "settings").
        if ($value[0] === '{' || $value[0] === '[') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return (string) json_encode($this->withoutSecretKeys($decoded), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        // A cell that starts like a formula would be run by Excel when the file is opened. Names and
        // messages come from outside (leads, WhatsApp), so such cells get a leading apostrophe.
        // Plain numbers such as "+91" or "-5" are left alone.
        if (strpbrk($value[0], "=+-@\t\r") !== false && preg_match('/^[+-][0-9][0-9 .,()-]*$/', $value) !== 1) {
            return "'".$value;
        }

        return $value;
    }

    /** @param  resource  $handle */
    private function writeLine($handle, array $line): void
    {
        if (fputcsv($handle, $line, ',', '"', '') === false) {
            throw new RuntimeException('A file of the export could not be written.');
        }
    }

    /** @param  array<string, string>  $folders */
    private function readme(array $folders, array $files): string
    {
        $days = max(1, (int) config('privacy.export_link_days', 7));
        $lines = [
            'DHANODE DATA EXPORT',
            '===================',
            'Created: '.now()->toDayDateTimeString().' ('.config('app.timezone').')',
            '',
            'This ZIP holds a copy of your data in Dhanode. It can be downloaded for '.$days.' days;',
            'after that the file is deleted from our servers. Keep it in a safe place: it holds',
            'personal details of you and, for business owners, of your leads and customers.',
            '',
            'HOW TO READ IT',
            '- Every file is a CSV table (UTF-8). It opens in Excel, Google Sheets or any text editor.',
            '- The first line of each file holds the column names.',
            '- Columns ending in "_id" point at the "id" column of another file.',
            '- A cell that begins with = + - or @ has an apostrophe in front, so a spreadsheet shows it',
            '  as text and never runs it as a formula.',
            '- Tables with no records are left out.',
            '- manifest.json lists the same files for programs.',
            '',
            'FOLDERS',
            '- personal/  your own account data',
        ];
        foreach ($folders as $folder => $name) {
            $lines[] = '- '.$folder.'/  business "'.$name.'"';
        }
        $lines[] = '';
        $lines[] = 'FILES';
        foreach ($files as $file) {
            $lines[] = '- '.$file['path'].' ('.number_format($file['rows']).' rows'
                .($file['truncated'] ? ', newest rows only: the table is too large to export in full' : '').'): '.$file['about'];
        }
        $lines = array_merge($lines, [
            '',
            'NOT INCLUDED',
            '- Passwords, one-time codes, login tokens, two-step login secrets and recovery codes.',
            '- Access keys and secrets of connected services (WhatsApp, Meta, Google, payment gateway, webhooks).',
            '- Media and uploaded files: WhatsApp photos, audio and documents, generated images and videos,',
            '  knowledge files, invoice PDFs. Download those from the app.',
            '- Raw technical records received from providers; what they contain is in the files above.',
            '- Data of other businesses and private data of other users.',
            '',
        ]);

        return implode("\r\n", $lines);
    }
}
