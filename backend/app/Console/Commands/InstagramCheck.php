<?php

namespace App\Console\Commands;

use App\Services\InstagramService;
use Illuminate\Console\Command;

class InstagramCheck extends Command
{
    protected $signature = 'instagram:check';

    protected $description = 'Instagram bağlantı ayarlarını kontrol eder';

    public function handle(InstagramService $ig): int
    {
        $rows = [
            ['INSTAGRAM_ENABLED', config('services.instagram.enabled') ? 'evet' : 'HAYIR'],
            ['INSTAGRAM_ACCOUNT_ID', config('services.instagram.account_id') ?: 'EKSİK'],
            ['INSTAGRAM_ACCESS_TOKEN', $ig->token() !== '' ? 'var' : 'EKSİK'],
            ['INSTAGRAM_APP_SECRET', config('services.instagram.app_secret') ? 'var' : 'EKSİK'],
            ['INSTAGRAM_VERIFY_TOKEN', config('services.instagram.verify_token') ? 'var' : 'EKSİK'],
            ['ANTHROPIC_API_KEY', config('services.chatbot.api_key') ? 'var' : 'EKSİK (bot yanıt veremez)'],
        ];
        $this->table(['Ayar', 'Durum'], $rows);

        if ($ig->token() === '') {
            return self::FAILURE;
        }

        try {
            $me = $ig->me();
            $this->info('Bağlı hesap: @' . ($me['username'] ?? '?') . ' (user_id: ' . ($me['user_id'] ?? '?') . ')');
            if (($me['user_id'] ?? null) && (string) $me['user_id'] !== (string) config('services.instagram.account_id')) {
                $this->warn('INSTAGRAM_ACCOUNT_ID, bağlı hesabın user_id değeriyle aynı değil. .env\'de ' . $me['user_id'] . ' kullanın.');
            }
        } catch (\Throwable $e) {
            $this->error('API erişimi başarısız: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->line('Webhook adresi: ' . url('/api/instagram/webhook'));
        return self::SUCCESS;
    }
}
