<?php

namespace App\Console\Commands;

use App\Services\InstagramService;
use App\Services\TelegramService;
use Illuminate\Console\Command;

class InstagramRefreshToken extends Command
{
    protected $signature = 'instagram:refresh-token';

    protected $description = 'Instagram erişim token\'ını 60 gün daha uzatır (haftalık otomatik çalışır)';

    public function handle(InstagramService $ig): int
    {
        if (!$ig->isConfigured()) {
            $this->warn('Instagram yapılandırılmamış, atlandı.');
            return self::SUCCESS;
        }

        try {
            $seconds = $ig->refreshToken();
            $this->info('Token yenilendi. Geçerlilik: ' . round($seconds / 86400) . ' gün.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            app(TelegramService::class)->sendMessage("⚠️ <b>Instagram token yenilenemedi</b>\n\n" . e($e->getMessage()) . "\n\nToken süresi dolarsa Instagram botu durur. INSTAGRAM_KURULUM.md → Token adımını tekrarlayın.");
            return self::FAILURE;
        }
    }
}
