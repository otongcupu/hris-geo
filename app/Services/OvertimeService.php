<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Holiday;
use Carbon\Carbon;

class OvertimeService
{
    public function __construct(private WorkdayService $workday) {}

    /**
     * Tentukan 'day_type' (normal/holiday) berdasarkan:
     * - Jika tanggal termasuk hari libur nasional ATAU bukan hari kerja employee -> 'holiday'
     * - Selain itu 'normal'
     */
    public function resolveDayType(Employee $emp, Carbon $date): string
    {
        $isHoliday = Holiday::query()->whereDate('date', $date->toDateString())->exists();
        if ($isHoliday) return 'holiday';

        // Jika bukan hari kerja -> holiday
        $workdays = (new \ReflectionClass($this->workday))->getMethod('countWorkingDays');
        // gunakan helper dari WorkdayService: hitung 1 hari; jika 0, berarti bukan workday.
        $one = $this->workday->countWorkingDays($emp, $date->copy(), $date->copy());
        return $one > 0 ? 'normal' : 'holiday';
    }

    public function multiplierFor(string $dayType): float
    {
        return $dayType === 'holiday' ? 2.00 : 1.50;
    }

    /**
     * Hitung durasi jam dari start ke end (dalam jam, 2 desimal).
     * Untuk versi awal, lembur harus di tanggal yang sama.
     */
    public function computeHours(Carbon $start, Carbon $end): float
    {
        $mins = $start->diffInMinutes($end);
        return round($mins / 60, 2);
    }
}
