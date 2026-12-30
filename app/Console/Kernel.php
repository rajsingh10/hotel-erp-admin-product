<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('license:verify')->daily();

        // Keep Baileys WhatsApp bridge alive without PM2 (shared host / cron only)
        $schedule->call(function () {
            $serverDir = base_path('whatsapp-session-server');
            if (! file_exists($serverDir . '/server.js')) {
                return;
            }

            $isHealthy = false;
            try {
                $isHealthy = app(\App\Services\WhatsappSessionService::class)->isServiceOnline();
            } catch (\Throwable $e) {
                $isHealthy = false;
            }

            if (! $isHealthy) {
                Log::warning('[WhatsApp Session Bridge Monitor] Node server was down. Auto-restarting in background...');
                try {
                    app(\App\Services\WhatsappSessionService::class)->restartServer();
                } catch (\Throwable $e) {
                    Log::warning('[WhatsApp Session Bridge Monitor] Restart failed: ' . $e->getMessage());
                }
            }
        })
            ->name('whatsapp:keep-session-server-alive')
            ->everyMinute()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
