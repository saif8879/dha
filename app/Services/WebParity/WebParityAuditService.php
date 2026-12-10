<?php

namespace App\Services\WebParity;

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Throwable;

class WebParityAuditService
{
    public function snapshot(): array
    {
        $web = $this->webRoutes();
        $apps = $this->flutterRoutes();
        $matrix = array_map(fn (string $path) => $this->matchAppRoute($path, $web), $apps);
        $counts = array_count_values(array_column($matrix, 'status'));

        return ['generated_at' => now()->toIso8601String(), 'git_commit' => $this->gitCommit(), 'api_contract_sha256' => hash_file('sha256', base_path('routes/api_v1.php')), 'summary' => ['flutter_routes' => count($apps), 'web_routes' => count($web), 'api_routes' => count($this->apiContract()), 'views' => count($this->files(resource_path('views'), 'blade.php')), 'controllers' => count($this->files(app_path('Http/Controllers'), 'php')), 'database_tables' => count($this->schemaTables()), 'working' => $counts['working'] ?? 0, 'partial' => $counts['partial'] ?? 0, 'static' => $counts['static'] ?? 0, 'broken' => $counts['broken'] ?? 0, 'missing' => $counts['missing'] ?? 0], 'matrix' => $matrix, 'web_routes' => $web, 'api_contract' => $this->apiContract(), 'schema' => ['tables' => $this->schemaTables(), 'migrations' => $this->files(database_path('migrations'), 'php')], 'seeders' => $this->files(database_path('seeders'), 'php'), 'access_control' => $this->accessControl()];
    }

    public function apiContract(): array
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn (LaravelRoute $r) => str_starts_with($r->uri(), 'api/v1/'))->map(fn (LaravelRoute $r) => ['methods' => array_values(array_diff($r->methods(), ['HEAD'])), 'uri' => $r->uri(), 'name' => str_starts_with((string) $r->getName(), 'generated::') ? null : $r->getName(), 'action' => $r->getActionName()])->sortBy(fn (array $r) => $r['uri'].'|'.implode(',', $r['methods']))->values()->all();
    }

    private function flutterRoutes(): array
    {
        $path = base_path('dhanode_app/lib/core/router/app_router.dart');
        if (! is_file($path)) {
            return [];
        } preg_match_all("/path:\\s*'([^']+)'/", file_get_contents($path), $m);

        return array_values(array_unique($m[1] ?? []));
    }

    private function webRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn (LaravelRoute $r) => ! str_starts_with($r->uri(), 'api/'))->map(function (LaravelRoute $r) {
            $view = $this->viewFor($r);

            return ['methods' => array_values(array_diff($r->methods(), ['HEAD'])), 'uri' => $r->uri(), 'name' => str_starts_with((string) $r->getName(), 'generated::') ? null : $r->getName(), 'action' => $r->getActionName(), 'view' => $view, 'view_exists' => $view ? view()->exists($view) : null, 'clickable' => in_array('GET', $r->methods(), true) && ! str_contains($r->uri(), '{')];
        })->sortBy('uri')->values()->all();
    }

    private function viewFor(LaravelRoute $route): ?string
    {
        $action = $route->getActionName();
        if (! str_contains($action, '@')) {
            return null;
        } [$class,$method] = explode('@', $action, 2);
        try {
            $ref = new ReflectionMethod($class, $method);
            $lines = file($ref->getFileName());
            $source = implode('', array_slice($lines, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));

            return preg_match("/view\\(\\s*['\"]([^'\"]+)/", $source, $m) ? $m[1] : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function matchAppRoute(string $path, array $web): array
    {
        $modules = config('web_parity.modules', []);
        $key = config('web_parity.path_aliases.'.$path, 'unmapped');
        $module = $modules[$key] ?? ['label' => 'Unmapped', 'owner' => 'Architecture', 'phase' => 0, 'web_names' => []];
        foreach ($modules as $candidateKey => $candidate) {
            if ($key !== 'unmapped') {
                break;
            }
            foreach ($candidate['app_prefixes'] as $prefix) {
                if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                    $key = $candidateKey;
                    $module = $candidate;
                    break 2;
                }
            }
        } $candidates = array_values(array_filter($web, function (array $r) use ($module) {
            foreach ($module['web_names'] as $prefix) {
                if (str_starts_with((string) $r['name'], $prefix)) {
                    return true;
                }
            }

            return false;
        }));
        $leaf = collect(explode('/', trim($path, '/')))->reject(fn ($part) => $part === '' || str_starts_with($part, ':'))->last();
        usort($candidates, function ($a, $b) use ($leaf) {
            $score = fn ($r) => $leaf && str_contains(str_replace('_', '-', $r['uri']), str_replace('_', '-', $leaf)) ? 1 : 0;

            return $score($b) <=> $score($a);
        });
        $matched = $candidates[0] ?? null;
        $override = config('web_parity.status_overrides.'.$path);
        $status = $override ?: ($matched ? (($matched['view'] === null || $matched['view_exists']) ? 'working' : 'broken') : ($candidates ? 'partial' : 'missing'));

        return ['app_path' => $path, 'module' => $key, 'module_label' => $module['label'], 'owner' => $module['owner'], 'phase' => $module['phase'], 'status' => $status, 'web_route' => $matched];
    }

    private function schemaTables(): array
    {
        $tables = [];
        foreach ($this->files(database_path('migrations'), 'php', true) as $file) {
            preg_match_all("/Schema::create\\(\\s*['\"]([^'\"]+)/", file_get_contents($file), $m);
            array_push($tables, ...($m[1] ?? []));
        }sort($tables);

        return array_values(array_unique($tables));
    }

    private function accessControl(): array
    {
        try {
            return ['roles' => Schema::hasTable('roles') ? DB::table('roles')->orderBy('scope_type')->orderBy('name')->get(['code', 'name', 'scope_type', 'is_system', 'is_active'])->map(fn ($r) => (array) $r)->all() : [], 'permissions' => Schema::hasTable('permissions') ? DB::table('permissions')->orderBy('module')->orderBy('code')->get(['module', 'code', 'name'])->map(fn ($r) => (array) $r)->all() : []];
        } catch (Throwable $e) {
            return ['roles' => [], 'permissions' => [], 'error' => $e->getMessage()];
        }
    }

    private function files(string $dir, string $suffix, bool $absolute = false): array
    {
        if (! is_dir($dir)) {
            return [];
        }$result = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
                $result[] = $absolute ? $file->getPathname() : str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname()));
            }
        }sort($result);

        return $result;
    }

    private function gitCommit(): ?string
    {
        $head = base_path('.git/HEAD');
        if (! is_file($head)) {
            return null;
        }$value = trim(file_get_contents($head));
        if (str_starts_with($value, 'ref: ')) {
            $ref = base_path('.git/'.substr($value, 5));

            return is_file($ref) ? substr(trim(file_get_contents($ref)), 0, 12) : null;
        }

        return substr($value, 0, 12);
    }
}
