<?php

namespace App\Console;

use App\Jobs\CloseAttendanceJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Terapkan timezone untuk SEMUA task yang dijadwalkan
        $schedule->timezone('Asia/Jakarta');

        // Tutup presensi harian: set TCK & MK
        $schedule->job(CloseAttendanceJob::class)
            ->dailyAt('23:55')          // jalan tiap hari jam 23:55 WIB
            ->name('close-attendance')  // nama task (opsional, berguna untuk monitoring)
            ->withoutOverlapping()      // hindari job ganda
            ->onOneServer();            // jika pakai multiple server/queue worker
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        // Daftarkan artisan commands di app/Console/Commands (jika ada)
        $this->load(__DIR__ . '/Commands');

        // Route untuk console commands
        require base_path('routes/console.php');
    }
}
