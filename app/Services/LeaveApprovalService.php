<?php

namespace App\Services;

use App\Models\{LeaveRequest, Presence, PresenceCode, Holiday, WorkGroup};
use Carbon\CarbonPeriod;

class LeaveApprovalService
{
    public function approve(LeaveRequest $lr, int $approverUserId): void
    {
        $lr->status = 'approved';
        $lr->approver_id = $approverUserId;
        $lr->approved_at = now();
        $lr->days = $this->countWorkingDays($lr);
        $lr->save();

        $codeId = PresenceCode::where('code', $lr->type)->value('id'); // CT atau CK

        // Buat/update presence per hari kerja
        foreach ($this->iterWorkingDates($lr) as $date) {
            $p = Presence::firstOrNew([
                'employee_id' => $lr->employee_id,
                'date'        => $date,
            ]);

            // Skip jika sudah ada CI/CO (karyawan tetap masuk)
            if ($p->exists && ($p->check_in_at || $p->check_out_at)) {
                continue;
            }

            $p->status_code_id = $codeId;
            $p->remarks = ($lr->type === 'CT' ? 'Cuti Tahunan' : 'Cuti Khusus') . ' (via approval)';
            $p->save();
        }
    }

    public function reject(LeaveRequest $lr, int $approverUserId): void
    {
        $lr->status = 'rejected';
        $lr->approver_id = $approverUserId;
        $lr->approved_at = null;
        $lr->save();
    }

    public function countWorkingDays(LeaveRequest $lr): int
    {
        $count = 0;
        foreach ($this->iterWorkingDates($lr) as $_) {
            $count++;
        }
        return $count;
    }

    /** Iterator tanggal kerja: sesuai work group & skip hari libur (HB/OF) */
    private function iterWorkingDates(LeaveRequest $lr): \Generator
    {
        $emp   = $lr->employee()->with('workGroup')->firstOrFail();
        $wg    = $emp->workGroup;
        $mask  = (int)($wg->work_days_mask ?? 0);

        $period = CarbonPeriod::create($lr->start_date, $lr->end_date);
        foreach ($period as $day) {
            // Skip libur nasional & off
            $isHoliday = Holiday::whereDate('date', $day->toDateString())->exists();
            if ($isHoliday) continue;

            // Cek hari kerja dari bitmask (Mon=1..Sun=64); Carbon: 1=Mon..7=Sun
            $bit = [1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16, 6 => 32, 7 => 64][$day->dayOfWeekIso] ?? 0;
            if (($mask & $bit) !== $bit) continue;

            yield $day->toDateString();
        }
    }
}
