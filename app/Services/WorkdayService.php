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

    public function isWorkingDay(Employee $emp, string $dateYmd): bool
    {
        $date = Carbon::parse($dateYmd)->startOfDay();

        // 1) Libur nasional?
        if (Holiday::whereDate('date', $date)->exists()) {
            return false;
        }

        // 2) Hari kerja dari WorkGroup
        $wg = $emp->workGroup; // pastikan relasi: Employee->workGroup()
        $weekdayIso = (int) $date->isoWeekday(); // 1=Mon ... 7=Sun
        $workDays = $this->resolveWorkDays($wg);

        return in_array($weekdayIso, $workDays, true);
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

        // 2) workdays JSON/CSV
        foreach (['workdays', 'days', 'work_days'] as $field) {
            if (array_key_exists($field, $wg->getAttributes()) && $wg->{$field}) {
                $val = $wg->{$field};
                $arr = is_array($val) ? $val : (str_contains($val, ',') ? array_map('trim', explode(',', $val)) : [$val]);
                // normalisasi ke lower
                $arr = array_map(fn($x) => strtolower(trim((string)$x)), $arr);
                $dict = [
                    'mon' => 1,
                    'monday' => 1,
                    'senin' => 1,
                    'tue' => 2,
                    'tuesday' => 2,
                    'selasa' => 2,
                    'wed' => 3,
                    'wednesday' => 3,
                    'rabu' => 3,
                    'thu' => 4,
                    'thursday' => 4,
                    'kamis' => 4,
                    'fri' => 5,
                    'friday' => 5,
                    'jumat' => 5,
                    'jum\'at' => 5,
                    'sat' => 6,
                    'saturday' => 6,
                    'sabtu' => 6,
                    'sun' => 7,
                    'sunday' => 7,
                    'minggu' => 7,
                    'ahad' => 7,
                    '1' => 1,
                    '2' => 2,
                    '3' => 3,
                    '4' => 4,
                    '5' => 5,
                    '6' => 6,
                    '7' => 7,
                ];
                $days = [];
                foreach ($arr as $token) {
                    if (isset($dict[$token])) $days[] = $dict[$token];
                }
                $days = array_values(array_unique($days));
                sort($days);
                return $days ?: $monFri;
            }
        }

        // 3) heuristik dari name/code
        $hint = strtolower(($wg->name ?? '') . ' ' . ($wg->code ?? ''));
        if (str_contains($hint, 'senin-sabtu') || str_contains($hint, 'mon-sat') || str_contains($hint, 'monday-saturday')) {
            return $monSat;
        }
        if (str_contains($hint, 'senin-jumat') || str_contains($hint, 'mon-fri') || str_contains($hint, 'monday-friday')) {
            return $monFri;
        }

        return $monFri;
    }
}
