<?php

namespace App\Services;

use App\Models\Presence;
use App\Models\PresenceCode;

class AttendanceService
{
    // 04:00:00–11:59:59 = Check-in; sisanya Check-out
    public function isCheckInWindow(\Carbon\Carbon $now): bool
    {
        return $now->between(
            $now->copy()->setTime(4, 0, 0),
            $now->copy()->setTime(11, 59, 59)
        );
    }

    // Hitung & set status sesuai aturan
    public function recomputeStatus(Presence $p): void
    {
        $code = 'MK';
        $shiftEnd = optional($p->employee->workShift)->end_time ?? '17:00:00';

        if ($p->check_in_at && $p->check_out_at) {
            // Dua timestamp ada → tentukan IN/DT/PA (prioritas: DT > PA > IN)
            if ($p->check_in_at->format('H:i:s') > '08:00:59') {
                $code = 'DT';
            } elseif ($p->check_out_at->format('H:i:s') < $shiftEnd) {
                $code = 'PA';
            } else {
                $code = 'IN';
            }
        } elseif ($p->check_in_at && !$p->check_out_at) {
            // Nanti di-close job jadi TCK jika lewat hari
            $code = 'IN';
        } elseif (!$p->check_in_at && $p->check_out_at) {
            $code = 'TCM';
        }

        $p->status_code_id = PresenceCode::where('code', $code)->value('id');
        $p->save();
    }
}
