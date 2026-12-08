<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInstagramWebhook;
use App\Services\InstagramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InstagramWebhookController extends Controller
{
    /** GET — Meta App Dashboard'da webhook kurulurken yapılan doğrulama. */
    public function verify(Request $request)
    {
        $token = (string) config('services.instagram.verify_token');

        // PHP, "hub.mode" gibi parametrelerdeki noktayı alt çizgiye çevirir
        if ($request->query('hub_mode') === 'subscribe'
            && $token !== ''
            && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /** POST — olay bildirimi. İmza doğrulanır, hemen 200 dönülür, işlem yanıttan sonra yapılır. */
    public function receive(Request $request, InstagramService $ig)
    {
        $raw = $request->getContent();

        if (!$ig->verifySignature($raw, $request->header('X-Hub-Signature-256'))) {
            Log::warning('Instagram webhook: geçersiz imza');
            return response()->json(['ok' => false], 403);
        }

        if (!$ig->isConfigured()) {
            return response()->json(['ok' => true, 'skipped' => 'disabled']);
        }

        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            ProcessInstagramWebhook::dispatchAfterResponse($payload);
        }

        return response()->json(['ok' => true]);
    }
}
