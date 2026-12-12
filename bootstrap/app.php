<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureWebPermission;
use App\Http\Middleware\EnsureWebSessionActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveBusinessContext;
use App\Http\Middleware\ResolveClientIp;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['prefix' => 'api/v1', 'middleware' => ['api', 'auth:sanctum']])
    ->withMiddleware(function (Middleware $middleware): void {
        // SECURITY (second pass): real visitor IP behind Cloudflare, optional Host allow-list, headers on the API too.
        $middleware->prepend(ResolveClientIp::class);
        $middleware->trustHosts(at: fn (): array => (array) config('launch.trusted_hosts', []), subdomains: false);
        $middleware->statefulApi();
        $middleware->api(prepend: [AssignRequestId::class], append: [SecurityHeaders::class]);
        $middleware->throttleApi();
        $middleware->web(append: [ResolveBusinessContext::class, HandleInertiaRequests::class, SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');
        $middleware->alias(['tenant' => ResolveTenant::class, 'super-admin' => EnsureSuperAdmin::class, 'business.context' => ResolveBusinessContext::class, 'web.session' => EnsureWebSessionActive::class, 'web.permission' => EnsureWebPermission::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Client\RequestException $e, Request $request) {
            if ($request->is('api/*')) {
                return \App\Support\ProviderFailureResponse::render($e);
            }
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Validation failed', 'VALIDATION_ERROR', 422, $e->errors());
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Unauthenticated', 'UNAUTHENTICATED', 401);
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();
                $code = match ($status) {
                    403 => 'FORBIDDEN',404 => 'RESOURCE_NOT_FOUND',409 => 'CONFLICT',429 => 'RATE_LIMITED',default => 'HTTP_ERROR'
                };

                return ApiResponse::error($e->getMessage() ?: 'Request failed', $code, $status)->withHeaders($e->getHeaders());
            }
        });
    })->create();
