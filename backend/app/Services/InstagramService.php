<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Instagram API with Instagram Login (graph.instagram.com) istemcisi.
 * Belgeler: developers.facebook.com/docs/instagram-platform
 */
class InstagramService
{
    /** Instagram mesaj metni sınırı: 1000 bayt (UTF-8). */
    private const MAX_TEXT_BYTES = 1000;

    /** Yenilenmiş token önbellekte (veritabanı) tutulur; yoksa .env'deki kullanılır. */
    private const TOKEN_CACHE_KEY = 'instagram.access_token';

    public function isConfigured(): bool
    {
        return (bool) config('services.instagram.enabled')
            && !empty(config('services.instagram.account_id'))
            && $this->token() !== '';
    }

    public function token(): string
    {
        return (string) (Cache::get(self::TOKEN_CACHE_KEY) ?: config('services.instagram.access_token'));
    }

    /**
     * Uzun ömürlü token'ı 60 gün daha uzatır (token en az 24 saatlik ve süresi dolmamış olmalı).
     *
     * @return int yeni token'ın geçerlilik süresi (saniye)
     */
    public function refreshToken(): int
    {
        $res = Http::acceptJson()->timeout(20)->get(rtrim((string) config('services.instagram.graph_url'), '/') . '/refresh_access_token', [
            'grant_type' => 'ig_refresh_token',
            'access_token' => $this->token(),
        ]);

        if ($res->failed() || !$res->json('access_token')) {
            throw new RuntimeException('Token yenilenemedi: ' . Str::limit($res->body(), 300));
        }

        Cache::forever(self::TOKEN_CACHE_KEY, $res->json('access_token'));

        return (int) $res->json('expires_in');
    }

    public function accountId(): string
    {
        return (string) config('services.instagram.account_id');
    }

    /** Webhook doğrulama: X-Hub-Signature-256 = "sha256=" + HMAC-SHA256(ham gövde, app secret). */
    public function verifySignature(string $rawBody, ?string $header): bool
    {
        $secret = (string) config('services.instagram.app_secret');
        if ($secret === '' || !$header || !str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256=' . hash_hmac('sha256', $rawBody, $secret), $header);
    }

    /**
     * DM metni gönderir; 1000 bayttan uzunsa paragraflardan bölerek birden fazla mesaj atar.
     *
     * @param  bool  $humanAgent  24 saat penceresi dışında (7 güne kadar) temsilci yanıtı için HUMAN_AGENT etiketi
     * @return string[] gönderilen mesaj ID'leri
     */
    public function sendText(string $igsid, string $text, bool $humanAgent = false): array
    {
        $ids = [];
        foreach ($this->splitText($text) as $chunk) {
            $body = [
                'recipient' => ['id' => $igsid],
                'message' => ['text' => $chunk],
            ];
            if ($humanAgent) {
                $body['messaging_type'] = 'MESSAGE_TAG';
                $body['tag'] = 'HUMAN_AGENT';
            }
            $ids[] = $this->post('/' . $this->accountId() . '/messages', $body)['message_id'] ?? null;
        }

        return array_values(array_filter($ids));
    }

    /**
     * Ürünleri kaydırılabilir kartlar (generic template) olarak gönderir.
     *
     * @param  array<int, array{name: string, image: ?string, url: string}>  $products
     */
    public function sendProductCards(string $igsid, array $products): ?string
    {
        $elements = collect($products)->take(10)->map(function ($p) {
            $url = $this->absoluteUrl($p['url']);
            $el = [
                'title' => Str::limit($p['name'], 77),
                'subtitle' => 'RipeHome',
                'default_action' => ['type' => 'web_url', 'url' => $url],
                'buttons' => [['type' => 'web_url', 'url' => $url, 'title' => 'İncele']],
            ];
            if (!empty($p['image'])) {
                $el['image_url'] = $this->absoluteUrl($p['image']);
            }
            return $el;
        })->values()->all();

        if (empty($elements)) {
            return null;
        }

        return $this->post('/' . $this->accountId() . '/messages', [
            'recipient' => ['id' => $igsid],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => ['template_type' => 'generic', 'elements' => $elements],
                ],
            ],
        ])['message_id'] ?? null;
    }

    /**
     * Yorum yapana özel mesaj (private reply). Yorum başına yalnızca BİR mesaj, yorumdan sonraki 7 gün içinde.
     *
     * @return array{recipient_id: ?string, message_id: ?string}
     */
    public function sendPrivateReply(string $commentId, string $text): array
    {
        $res = $this->post('/' . $this->accountId() . '/messages', [
            'recipient' => ['comment_id' => $commentId],
            'message' => ['text' => $this->splitText($text)[0]],
        ]);

        return ['recipient_id' => $res['recipient_id'] ?? null, 'message_id' => $res['message_id'] ?? null];
    }

    /** Yoruma herkese açık yanıt. */
    public function replyToComment(string $commentId, string $text): ?string
    {
        return $this->post('/' . $commentId . '/replies', ['message' => $text])['id'] ?? null;
    }

    /** Bağlı hesabın bilgileri (kurulum kontrolü için). */
    public function me(): array
    {
        $res = $this->client()->get($this->base() . '/me', ['fields' => 'user_id,username']);
        if ($res->failed()) {
            throw new RuntimeException('Instagram API: ' . $res->body());
        }
        return $res->json() ?? [];
    }

    public function absoluteUrl(string $url): string
    {
        if (preg_match('#^https?://#', $url)) {
            return $url;
        }
        return rtrim((string) config('services.instagram.site_url'), '/') . '/' . ltrim($url, '/');
    }

    /** UTF-8 karakterleri bölmeden, mümkünse paragraf/cümle sınırından 1000 baytlık parçalara ayırır. */
    public function splitText(string $text): array
    {
        $text = trim($text);
        if (strlen($text) <= self::MAX_TEXT_BYTES) {
            return [$text];
        }

        $chunks = [];
        $current = '';
        foreach (preg_split('/(?<=\n)|(?<=[.!?] )/u', $text) as $piece) {
            if (strlen($current . $piece) > self::MAX_TEXT_BYTES && $current !== '') {
                $chunks[] = trim($current);
                $current = '';
            }
            while (strlen($piece) > self::MAX_TEXT_BYTES) {
                $cut = mb_strcut($piece, 0, self::MAX_TEXT_BYTES, 'UTF-8');
                $chunks[] = trim($cut);
                $piece = substr($piece, strlen($cut));
            }
            $current .= $piece;
        }
        if (trim($current) !== '') {
            $chunks[] = trim($current);
        }

        return $chunks;
    }

    private function post(string $path, array $body): array
    {
        $res = $this->client()->post($this->base() . $path, $body);

        if ($res->failed()) {
            Log::warning('Instagram API hatası', ['path' => $path, 'status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Instagram API ' . $res->status() . ': ' . Str::limit($res->body(), 300));
        }

        return $res->json() ?? [];
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->token())
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function base(): string
    {
        return rtrim((string) config('services.instagram.graph_url'), '/') . '/' . config('services.instagram.api_version');
    }
}
