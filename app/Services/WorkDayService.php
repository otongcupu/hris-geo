<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Holiday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class WorkdayService
{
    /**
     * Hitung jumlah hari kerja (inkl. start & end) untuk seorang karyawan.
     * - Menggunakan jadwal kerja employee->workGroup (Mon–Fri / Mon–Sat / custom).
     * - Mengecualikan tanggal libur nasional dari tabel holidays.
     */
    public function countWorkingDays(Employee $emp, Carbon $start, Carbon $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }

        // 1) Tentukan daftar hari kerja (ISO 1=Mon ... 7=Sun)
        $workdays = $this->resolveWorkdays($emp); // ex: [1,2,3,4,5] atau [1,2,3,4,5,6]

        // 2) Ambil libur nasional di rentang (format Y-m-d -> string set)
        $holidays = Holiday::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->map(fn($d) => (string)$d)
            ->all();
        $holidaySet = array_flip($holidays); // for O(1) lookup

        // 3) Iterasi periode inklusif
        $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());
        $count = 0;
        foreach ($period as $day) {
            $iso = (int) $day->isoWeekday(); // 1..7
            $isWorkday = in_array($iso, $workdays, true);
            $isHoliday = isset($holidaySet[$day->toDateString()]);
            if ($isWorkday && !$isHoliday) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Ambil hari kerja dari WorkGroup employee.
     * Dukungan:
     * - Jika ada field JSON/array 'work_days' → gunakan itu.
     * - Fallback berdasarkan code/name: 'Mon-Fri' → [1..5], 'Mon-Sat' → [1..6].
     * - Default: [1..5].
     */
    private function resolveWorkdays(Employee $emp): array
    {
        $wg = $emp->workGroup ?? null;

        // Jika ada kolom work_days (array [1..7])
        if ($wg && is_array($wg->work_days ?? null) && !empty($wg->work_days)) {
            return array_values(array_unique(array_map('intval', $wg->work_days)));
        }

        $code = strtolower(trim($wg->code ?? $wg->name ?? ''));
        if (str_contains($code, 'mon-sat') || str_contains($code, 'senin-sabtu') || str_contains($code, 'mon sat')) {
            return [1, 2, 3, 4, 5, 6];
        }
        // default Mon–Fri
        return [1, 2, 3, 4, 5];
    }
}
