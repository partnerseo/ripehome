<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\InstagramComment;
use App\Models\InstagramRule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Instagram webhook olaylarını işler (ManyChat benzeri):
 *  - DM gelince yapay zeka botu yanıtlar (web sitesindeki botla aynı beyin).
 *  - Yorum, admin panelde tanımlı bir kurala uyarsa: herkese açık yanıt + özel DM.
 *  - Temsilci Instagram uygulamasından elle yazarsa o sohbette bot otomatik susar.
 */
class InstagramAutomation
{
    public function __construct(
        private InstagramService $ig,
        private ChatbotService $bot,
    ) {
    }

    public function handle(array $payload): void
    {
        if (($payload['object'] ?? null) !== 'instagram') {
            return;
        }

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $event) {
                $this->safely(fn () => $this->handleMessaging($event), 'messaging', $event);
            }
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) === 'comments') {
                    $this->safely(fn () => $this->handleComment($change['value'] ?? []), 'comment', $change);
                }
            }
        }
    }

    // ─── DM ──────────────────────────────────────────────────────────────────

    private function handleMessaging(array $event): void
    {
        $message = $event['message'] ?? null;
        if (!$message || !empty($message['is_deleted']) || !empty($message['is_self'])) {
            return;
        }

        $mid = $message['mid'] ?? null;
        $senderId = (string) ($event['sender']['id'] ?? '');
        $recipientId = (string) ($event['recipient']['id'] ?? '');

        // Bizim hesabın gönderdiği mesajın kopyası (echo)
        if (!empty($message['is_echo']) || $senderId === $this->ig->accountId()) {
            $this->handleEcho($recipientId, $mid, (string) ($message['text'] ?? ''));
            return;
        }

        if ($mid && ChatMessage::where('external_id', $mid)->exists()) {
            return; // Meta aynı bildirimi tekrar gönderebilir
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') {
            $text = !empty($message['attachments'])
                ? '(Kullanıcı metin olmadan bir medya/gönderi paylaştı.)'
                : '';
        }
        if ($text === '') {
            return;
        }

        $conversation = $this->conversationFor($senderId);

        try {
            $userMsg = $conversation->messages()->create([
                'role' => 'user',
                'content' => Str::limit($text, 2000, ''),
                'external_id' => $mid,
            ]);
        } catch (UniqueConstraintViolationException) {
            return; // eşzamanlı tekrar bildirim
        }

        $conversation->fill(['last_user_message_at' => now(), 'is_read' => false])->save();

        if (!$conversation->bot_paused && $this->bot->isConfigured()) {
            $this->replyWithBot($conversation, $text, $userMsg->id);
        }

        $this->touch($conversation);
    }

    private function replyWithBot(ChatConversation $conversation, string $text, int $userMsgId): void
    {
        $result = $this->bot->reply($conversation, $text, $userMsgId);

        $ids = $result['text'] !== '' ? $this->ig->sendText($conversation->external_user_id, $result['text']) : [];
        if (!empty($result['products'])) {
            try {
                $ids[] = $this->ig->sendProductCards($conversation->external_user_id, $result['products']);
            } catch (\Throwable $e) {
                // Kart gönderilemezse (ör. masaüstü / desteklenmeyen) linkleri düz metin olarak gönder
                $ids = array_merge($ids, $this->ig->sendText($conversation->external_user_id, $this->productLinks($result['products'])));
            }
        }

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['text'],
            'products' => $result['products'] ?: null,
            'external_id' => $ids[0] ?? null,
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ]);

        if ($result['needs_human'] && !$conversation->needs_human) {
            $conversation->update(['needs_human' => true]);
            $this->notifyAdmin($conversation, $text);
        }
    }

    /**
     * Instagram'dan elle yazılan mesajlar da webhook'a "echo" olarak gelir.
     * Bizim gönderdiklerimizi atla; temsilcinin uygulamadan yazdıklarını kaydet ve botu sustur.
     */
    private function handleEcho(string $userId, ?string $mid, string $text): void
    {
        if ($userId === '' || ($mid && ChatMessage::where('external_id', $mid)->exists())) {
            return;
        }

        $conversation = ChatConversation::where('channel', 'instagram')->where('external_user_id', $userId)->first();
        if (!$conversation) {
            return;
        }

        // API çağrısı dönmeden echo gelmiş olabilir: son 2 dakikada botun yazdığı metinlerden biriyse yoksay
        $recentBot = $conversation->messages()
            ->reorder()->latest('id')->limit(5)->get()
            ->filter(fn ($m) => in_array($m->role, ['assistant', 'admin']) && $m->created_at->gt(now()->subMinutes(2)));
        $normalized = trim($text);
        if ($normalized === '' || $recentBot->contains(fn ($m) => str_contains($m->content, $normalized) || str_contains($normalized, trim($m->content)))) {
            return;
        }

        try {
            $conversation->messages()->create(['role' => 'admin', 'content' => $normalized, 'external_id' => $mid]);
        } catch (UniqueConstraintViolationException) {
            return;
        }
        $conversation->update(['bot_paused' => true, 'needs_human' => false]);
        $this->touch($conversation);
    }

    // ─── Yorumlar ────────────────────────────────────────────────────────────

    private function handleComment(array $value): void
    {
        $commentId = (string) ($value['id'] ?? $value['comment_id'] ?? '');
        $fromId = (string) ($value['from']['id'] ?? '');
        $text = (string) ($value['text'] ?? '');
        $mediaId = $value['media']['id'] ?? null;

        // Kendi yanıtlarımız da yorum olarak gelir → döngüye girmemek için atla
        if ($commentId === '' || $fromId === '' || $fromId === $this->ig->accountId()) {
            return;
        }

        try {
            $log = InstagramComment::create([
                'comment_id' => $commentId,
                'media_id' => $mediaId,
                'from_id' => $fromId,
                'username' => $value['from']['username'] ?? null,
                'text' => Str::limit($text, 2000, ''),
            ]);
        } catch (UniqueConstraintViolationException) {
            return; // bu yorum zaten işlendi
        }

        // Yanıtlara verilen yanıtlarda (alt yorum) otomasyon çalışmaz
        if (!empty($value['parent_id'])) {
            return;
        }

        $rule = InstagramRule::where('is_active', true)->orderBy('order')->orderBy('id')->get()
            ->first(fn (InstagramRule $r) => $r->matches($text, $mediaId));

        if (!$rule) {
            return;
        }

        $log->update(['instagram_rule_id' => $rule->id]);
        $rule->increment('trigger_count');

        $errors = [];

        if ($public = $rule->pickPublicReply()) {
            try {
                $this->ig->replyToComment($commentId, $this->personalize($public, $value));
            } catch (\Throwable $e) {
                $errors[] = 'Herkese açık yanıt: ' . $e->getMessage();
            }
        }

        try {
            $this->sendCommentDm($rule, $value, $commentId, $fromId, $text);
        } catch (\Throwable $e) {
            $errors[] = 'DM: ' . $e->getMessage();
        }

        $log->update([
            'status' => $errors ? 'failed' : 'replied',
            'error' => $errors ? Str::limit(implode("\n", $errors), 1000) : null,
        ]);
    }

    private function sendCommentDm(InstagramRule $rule, array $value, string $commentId, string $fromId, string $commentText): void
    {
        $conversation = $this->conversationFor($fromId, $value['from']['username'] ?? null);

        // Yorum, sohbet geçmişine bağlam olarak kaydedilir (kullanıcı DM'den yanıt verirse bot neyi kastettiğini bilir)
        $userMsg = $conversation->messages()->create([
            'role' => 'user',
            'content' => '[Gönderiye yorum] ' . Str::limit($commentText, 1000, ''),
        ]);

        $products = [];
        $tokens = ['input_tokens' => null, 'output_tokens' => null];

        if (filled($rule->dm_text)) {
            $dm = $this->personalize($rule->dm_text, $value);
        } elseif ($this->bot->isConfigured()) {
            $result = $this->bot->reply($conversation, $commentText, $userMsg->id, false, $commentText);
            $products = $result['products'];
            $tokens = ['input_tokens' => $result['input_tokens'], 'output_tokens' => $result['output_tokens']];
            // Özel yanıtta tek mesaj hakkı var → ürünleri link olarak metne ekle
            $dm = trim($result['text'] . ($products ? "\n\n" . $this->productLinks($products) : ''));
        } else {
            return;
        }

        $res = $this->ig->sendPrivateReply($commentId, $dm);

        $conversation->messages()->create(array_merge([
            'role' => 'assistant',
            'content' => $dm,
            'products' => $products ?: null,
            'external_id' => $res['message_id'],
        ], $tokens));

        $this->touch($conversation);
    }

    // ─── Yardımcılar ─────────────────────────────────────────────────────────

    private function conversationFor(string $igsid, ?string $username = null): ChatConversation
    {
        $conversation = ChatConversation::firstOrCreate(
            ['channel' => 'instagram', 'external_user_id' => $igsid],
            ['session_id' => (string) Str::uuid(), 'locale' => 'tr'],
        );

        if ($username && $conversation->external_username !== $username) {
            $conversation->update(['external_username' => $username]);
        }

        return $conversation;
    }

    private function touch(ChatConversation $conversation): void
    {
        $conversation->update([
            'message_count' => $conversation->messages()->count(),
            'last_message_at' => now(),
            'is_read' => false,
        ]);
    }

    /** {kullanici} → @kullaniciadi */
    private function personalize(string $text, array $value): string
    {
        $username = $value['from']['username'] ?? '';
        return trim(str_replace(['{kullanici}', '{username}'], $username ? '@' . $username : '', $text));
    }

    private function productLinks(array $products): string
    {
        return collect($products)
            ->map(fn ($p) => '• ' . $p['name'] . ': ' . $this->ig->absoluteUrl($p['url']))
            ->implode("\n");
    }

    private function notifyAdmin(ChatConversation $conversation, string $lastMessage): void
    {
        try {
            app(TelegramService::class)->sendMessage(
                "📸 <b>Instagram DM: müşteri temsilci istiyor</b>\n\n"
                . ($conversation->external_username ? 'Kullanıcı: @' . e($conversation->external_username) . "\n" : '')
                . 'Son mesaj: ' . e(Str::limit($lastMessage, 300)) . "\n\n"
                . "Admin panel → Mesajlar → Sohbetler (#{$conversation->id})"
            );
        } catch (\Throwable $e) {
            Log::warning('Instagram Telegram bildirimi gönderilemedi: ' . $e->getMessage());
        }
    }

    private function safely(callable $fn, string $type, array $data): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::error("Instagram {$type} işlenemedi: " . $e->getMessage(), ['data' => $data]);
        }
    }
}
