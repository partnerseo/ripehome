<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sohbet botu: diğer API isteklerinden bağımsız sayaç (düz throttle:X,Y tüm rotalarda aynı IP sayacını paylaşır)
        RateLimiter::for('chatbot-send', fn (Request $request) => [
            Limit::perMinute(10)->by('chat-send-min:' . $request->ip()),
            Limit::perDay(150)->by('chat-send-day:' . $request->ip()),
        ]);
        RateLimiter::for('chatbot-read', fn (Request $request) => Limit::perMinute(30)->by('chat-read:' . $request->ip()));
    }
}
