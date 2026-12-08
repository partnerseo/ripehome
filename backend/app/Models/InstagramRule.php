<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InstagramRule extends Model
{
    protected $fillable = [
        'name', 'keywords', 'match_type', 'media_id', 'public_reply', 'dm_text', 'is_active', 'order', 'trigger_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
        'trigger_count' => 'integer',
    ];

    /** Yorum bu kurala uyuyor mu? Türkçe büyük/küçük harf ve noktalama farkını yok sayar. */
    public function matches(string $text, ?string $mediaId): bool
    {
        if ($this->media_id && $this->media_id !== $mediaId) {
            return false;
        }

        $keywords = collect(explode(',', (string) $this->keywords))
            ->map(fn ($k) => self::normalize($k))
            ->filter()
            ->values();

        if ($keywords->isEmpty()) {
            return true; // anahtar kelime yoksa tüm yorumlar
        }

        $normalized = self::normalize($text);

        return $keywords->contains(function ($k) use ($normalized) {
            if ($this->match_type === 'exact') {
                return $normalized === $k;
            }
            // kelime sınırıyla ara: "fiyat" → "fiyat?", "fiyatı nedir" eşleşir; "zfiyat" eşleşmez
            return (bool) preg_match('/(^|\s)' . preg_quote($k, '/') . '/u', $normalized);
        });
    }

    public static function normalize(string $text): string
    {
        $text = str_replace(['I', 'İ'], ['ı', 'i'], $text);
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Herkese açık yanıt varyantlarından birini rastgele seç (aynı metni tekrar tekrar yazmak spam sayılabilir). */
    public function pickPublicReply(): ?string
    {
        $lines = collect(preg_split('/\r?\n/', (string) $this->public_reply))->map(fn ($l) => trim($l))->filter()->values();
        return $lines->isEmpty() ? null : $lines->random();
    }
}
