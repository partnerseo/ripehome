<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\ChatbotService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private const LOCALES = ['tr', 'en', 'ar', 'ru', 'de'];

    private const FALLBACK = [
        'tr' => 'Şu an yanıt veremiyorum. Lütfen WhatsApp veya telefonla bize ulaşın.',
        'en' => "I can't reply right now. Please reach us via WhatsApp or phone.",
        'ar' => 'لا أستطيع الرد الآن. يرجى التواصل معنا عبر واتساب أو الهاتف.',
        'ru' => 'Сейчас я не могу ответить. Пожалуйста, свяжитесь с нами через WhatsApp или по телефону.',
        'de' => 'Ich kann gerade nicht antworten. Bitte kontaktieren Sie uns per WhatsApp oder Telefon.',
    ];

    public function __construct(private ChatbotService $bot)
    {
    }

    /** POST /api/sohbet — ziyaretçi mesajı gönderir, bot yanıtı döner. */
    public function send(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['nullable', 'uuid'],
            'message'    => ['required', 'string', 'max:1000'],
            'locale'     => ['nullable', 'string', 'in:' . implode(',', self::LOCALES)],
            'page_url'   => ['nullable', 'string', 'max:500'],
        ]);

        $locale = $data['locale'] ?? 'tr';
        $member = $request->attributes->get('member');
        $isMember = $this->canSeePrices($member);

        $conversation = !empty($data['session_id'])
            ? ChatConversation::where('session_id', $data['session_id'])->first()
            : null;

        if (!$conversation) {
            $conversation = ChatConversation::create([
                'session_id' => (string) Str::uuid(),
                'locale'     => $locale,
                'page_url'   => $data['page_url'] ?? null,
                'ip'         => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            ]);
        }

        // Konuşma başına üst sınır (kötüye kullanım / maliyet koruması)
        if ($conversation->message_count >= 100) {
            return response()->json(['success' => false, 'message' => 'Mesaj sınırına ulaşıldı.'], 429);
        }

        $conversation->update([
            'locale'    => $locale,
            'page_url'  => $data['page_url'] ?? $conversation->page_url,
            'member_id' => $member?->id ?? $conversation->member_id,
        ]);

        $text = trim($data['message']);
        $userMsg = $conversation->messages()->create(['role' => 'user', 'content' => $text]);

        $replies = [];

        // Admin konuşmayı devraldıysa bot susar, mesaj sadece kaydedilir
        if (!$conversation->bot_paused && $this->bot->isConfigured()) {
            try {
                // Mevcut mesaj geçmişten hariç tutulur; reply() onu ürün bağlamıyla birlikte ekler.
                $result = $this->bot->reply($conversation, $text, $userMsg->id, $isMember);

                $botMsg = $conversation->messages()->create([
                    'role'          => 'assistant',
                    'content'       => $result['text'],
                    'products'      => $result['products'] ?: null,
                    'input_tokens'  => $result['input_tokens'],
                    'output_tokens' => $result['output_tokens'],
                ]);
                $replies[] = $botMsg;

                if ($result['needs_human'] && !$conversation->needs_human) {
                    $conversation->needs_human = true;
                    $this->notifyAdmin($conversation, $text);
                }
            } catch (\Throwable $e) {
                Log::error('Chatbot error: ' . $e->getMessage(), ['conversation' => $conversation->id]);
                $replies[] = $conversation->messages()->create([
                    'role'    => 'assistant',
                    'content' => self::FALLBACK[$locale] ?? self::FALLBACK['tr'],
                ]);
            }
        }

        $conversation->is_read = false;
        $conversation->message_count = $conversation->messages()->count();
        $conversation->last_message_at = now();
        $conversation->save();

        return response()->json([
            'success'    => true,
            'session_id' => $conversation->session_id,
            'user_message_id' => $userMsg->id,
            'messages'   => array_map(fn ($m) => $this->present($m, $isMember), $replies),
        ]);
    }

    /** GET /api/sohbet/{session_id}?after=ID — geçmiş / yeni mesajlar (admin yanıtları için polling). */
    public function history(Request $request, string $sessionId)
    {
        if (!Str::isUuid($sessionId)) {
            return response()->json(['success' => false], 404);
        }

        $conversation = ChatConversation::where('session_id', $sessionId)->first();
        if (!$conversation) {
            return response()->json(['success' => false], 404);
        }

        $after = (int) $request->query('after', 0);
        $isMember = $this->canSeePrices($request->attributes->get('member'));

        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->limit(200)
            ->get()
            ->map(fn ($m) => $this->present($m, $isMember));

        return response()->json(['success' => true, 'messages' => $messages]);
    }

    /** Fiyatları sadece onaylı ve yasaklı olmayan üyeler görür (sitedeki kural). */
    private function canSeePrices($member): bool
    {
        return $member !== null && $member->isActive();
    }

    /** Fiyatlar yalnızca giriş yapmış üyelere gösterilir (sitedeki PriceDisplay ile aynı kural). */
    private function present(ChatMessage $m, bool $isMember): array
    {
        $products = array_map(function ($p) use ($isMember) {
            if (!$isMember) {
                $p['price'] = null;
            }
            return $p;
        }, $m->products ?? []);

        return [
            'id'       => $m->id,
            'role'     => $m->role,
            'content'  => $m->content,
            'products' => $products,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    private function notifyAdmin(ChatConversation $conversation, string $lastMessage): void
    {
        try {
            app(TelegramService::class)->sendMessage(
                "💬 <b>Sohbet botu: müşteri temsilci istiyor</b>\n\n"
                . "Dil: " . strtoupper($conversation->locale) . "\n"
                . "Son mesaj: " . e(Str::limit($lastMessage, 300)) . "\n\n"
                . "Admin panel → Mesajlar → Sohbetler (#{$conversation->id})"
            );
        } catch (\Throwable $e) {
            Log::warning('Chatbot Telegram bildirimi gönderilemedi: ' . $e->getMessage());
        }
    }
}
