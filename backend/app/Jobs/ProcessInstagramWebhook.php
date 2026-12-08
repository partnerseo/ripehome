<?php

namespace App\Jobs;

use App\Services\InstagramAutomation;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Webhook'u Meta'ya hemen 200 döndükten SONRA işler (dispatchAfterResponse).
 * Kuyruk işçisi (queue worker) gerektirmez; cPanel'de de çalışır.
 */
class ProcessInstagramWebhook
{
    use Dispatchable;

    public function __construct(public array $payload)
    {
    }

    public function handle(InstagramAutomation $automation): void
    {
        $automation->handle($this->payload);
    }
}
