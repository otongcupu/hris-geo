<?php

namespace App\Services;

use App\Models\{AttendanceAdjustment, Presence, PresenceCode, Holiday, Employee};
use Carbon\CarbonPeriod;

class AttendanceAdjustmentService
{
    /** Terapkan adjustment ke presences (rentang hari kerja, skip libur) */
    public function apply(AttendanceAdjustment $adj): void
    {
        $emp   = Employee::with('workGroup')->findOrFail($adj->employee_id);
        $mask  = (int)($emp->workGroup?->work_days_mask ?? 0);
        $codeId = PresenceCode::where('code', $adj->type)->value('id');

        $period = CarbonPeriod::create($adj->start_date, $adj->end_date);
        foreach ($period as $day) {
            // Skip holiday
            if (Holiday::whereDate('date', $day->toDateString())->exists()) continue;

            // Check workday by bitmask (Mon=1..Sun=64)
            $bit = [1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16, 6 => 32, 7 => 64][$day->dayOfWeekIso] ?? 0;
            if (($mask & $bit) !== $bit) continue;

            // Get or create presence of that day
            $p = Presence::firstOrNew([
                'employee_id' => $emp->id,
                'date'        => $day->toDateString(),
            ]);

            // Jangan timpa jika sudah ada CI/CO
            if ($p->exists && ($p->check_in_at || $p->check_out_at)) {
                continue;
            }

            $p->status_code_id = $codeId;
            $p->remarks = $this->remarksFromType($adj->type);
            $p->save();
        }
    }

    private function remarksFromType(string $type): string
    {
        return match ($type) {
            'SD' => 'Sakit (surat dokter)',
            'CT' => 'Cuti Tahunan (adjustment)',
            'CTD' => 'Cuti Tidak Dibayar (adjustment)',
            default => 'Adjustment',
        };
    }
}
