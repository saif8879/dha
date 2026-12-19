<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\AppLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class AppLinkController extends Controller
{
    /** Android App Links verification. Must answer 200 with JSON directly: Android does not follow redirects here. */
    public function assetLinks(): JsonResponse
    {
        return response()->json(AppLinks::statements(), 200, ['Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES);
    }

    /** The app is not installed, or the link was opened on a computer: show the same thing on the website. */
    public function open(string $path = 'dashboard'): RedirectResponse
    {
        $target = AppLinks::webPath($path);
        abort_unless($target !== null, 404);

        return redirect($target);
    }
}
