<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SocialAuditLog;
use App\Models\SocialConnection;
use App\Models\SocialMedia;
use App\Services\Social\InstagramFeedPhoto;
use App\Services\Social\SocialAudit;
use App\Services\Social\SocialOAuthService;
use App\Services\Social\SocialWebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Endpoints Meta calls: webhooks, deauthorize and data deletion callbacks, and the signed media download. */
class SocialWebhookController extends Controller
{
    public function verify(Request $r, string $provider, SocialWebhookService $webhooks)
    {
        $challenge = $webhooks->challenge($provider, $r);

        return $challenge === null ? response('Forbidden', 403) : response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $r, string $provider, SocialWebhookService $webhooks)
    {
        $raw = $r->getContent();
        if (! $webhooks->signatureValid($provider, $raw, $r->header('X-Hub-Signature-256'))) {
            Log::warning('Social webhook refused: bad signature', ['provider' => $provider]);

            return response()->json(['error' => 'invalid signature'], 401);
        }
        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'invalid payload'], 400);
        }

        return response()->json(['received' => $webhooks->ingest($provider, $payload)]);
    }

    /** The person removed the app from their Instagram/Threads settings: stop using the account. */
    public function deauthorize(Request $r, string $provider, SocialOAuthService $oauth)
    {
        $userId = $this->signedUserId($provider, (string) $r->input('signed_request'));
        if ($userId === null) {
            return response()->json(['error' => 'invalid signed_request'], 400);
        }
        foreach ($this->connections($provider, $userId) as $connection) {
            if ($connection->status !== 'disconnected') {
                $oauth->disconnect($connection, null, 'The app was removed in '.ucfirst($provider).'.');
            }
        }

        return response()->json(['ok' => true]);
    }

    /** Meta's data deletion request: the account's connection, messages and comments are deleted. */
    public function dataDeletion(Request $r, string $provider)
    {
        $userId = $this->signedUserId($provider, (string) $r->input('signed_request'));
        if ($userId === null) {
            return response()->json(['error' => 'invalid signed_request'], 400);
        }
        $code = Str::lower((string) Str::ulid());
        $deleted = 0;
        foreach ($this->connections($provider, $userId) as $connection) {
            $connection->delete();
            $deleted++;
        }
        SocialAudit::record(null, null, $provider, 'data_deletion', null, null, ['confirmation_code' => $code, 'connections' => $deleted]);

        return response()->json(['url' => url('/api/v1/social/deletion/'.$code), 'confirmation_code' => $code]);
    }

    public function deletionStatus(string $code)
    {
        $found = SocialAuditLog::where('action', 'data_deletion')->where('details->confirmation_code', $code)->exists();

        return response()->json(['confirmation_code' => $code, 'status' => $found ? 'completed' : 'unknown']);
    }

    /** Meta downloads post media from here. The link is signed and expires; it serves exactly one stored file. */
    public function media(Request $r, string $media)
    {
        $file = SocialMedia::where('public_id', $media)->firstOrFail();
        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);
        $headers = ['Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex'];
        if ($r->query('instagram_feed') === '1') {
            abort_unless(InstagramFeedPhoto::canConvert($file), 422);
            $jpeg = InstagramFeedPhoto::jpeg($disk->path($file->path));
            abort_if($jpeg === null, 422);

            return response($jpeg, 200, $headers + ['Content-Type' => 'image/jpeg', 'Content-Length' => (string) strlen($jpeg)]);
        }

        return $disk->response($file->path, basename($file->path), $headers + ['Content-Type' => $file->mime]);
    }

    private function signedUserId(string $provider, string $signed): ?string
    {
        $secret = (string) config($provider.'.app_secret');
        if ($secret === '' || ! str_contains($signed, '.')) {
            return null;
        }
        [$sig, $payload] = explode('.', $signed, 2);
        $decode = fn (string $v) => base64_decode(strtr($v, '-_', '+/').str_repeat('=', (4 - strlen($v) % 4) % 4), true);
        $expected = hash_hmac('sha256', $payload, $secret, true);
        $given = $decode($sig);
        if ($given === false || ! hash_equals($expected, $given)) {
            return null;
        }
        $data = json_decode((string) $decode($payload), true);
        $id = $data['user_id'] ?? null;

        return is_scalar($id) && (string) $id !== '' ? (string) $id : null;
    }

    private function connections(string $provider, string $userId)
    {
        return SocialConnection::where('provider', $provider)->where(fn ($q) => $q->where('provider_user_id', $userId)->orWhere('alt_user_id', $userId))->get();
    }
}
