<?php

namespace App\Services;

use App\Models\{BusinessTrip, BusinessTripRate, Presence, PresenceCode, Holiday, Employee};
use Carbon\CarbonPeriod;

class BusinessTripService
{
    /** Hitung komponen biaya berdasarkan rate & input trip */
    public function compute(BusinessTrip $bt): BusinessTrip
    {
        /** @var BusinessTripRate $r */
        $r = $bt->rate()->firstOrFail();

        // total hari kalender
        $days = $bt->start_date->diffInDays($bt->end_date) + 1;
        $bt->days = $days;

        $bt->amount_pocket = $days * (float)$r->daily_pocket;
        $bt->amount_meal   = $days * (float)$r->daily_meal;

        // transport: 0 jika gunakan kendaraan kantor
        $bt->amount_transport = $bt->use_office_vehicle ? 0 : ($days * (float)$r->daily_transport);

        // hotel: jika user input total aktual (nota), pakai itu, jika kosong & ada plafon → pakai min(nights*cap, amount input)
        $nights = (int)($bt->hotel_nights ?? 0);
        if ($bt->hotel_amount && $bt->hotel_amount > 0) {
            $bt->amount_hotel = (float)$bt->hotel_amount;
        } elseif ($r->hotel_cap && $nights > 0) {
            $bt->amount_hotel = $nights * (float)$r->hotel_cap;
        } else {
            $bt->amount_hotel = 0;
        }

        $bt->amount_total = $bt->amount_pocket + $bt->amount_meal + $bt->amount_transport + $bt->amount_hotel;
        return $bt;
    }

    /** Approve trip: set status + buat Presence DLK di HARI KERJA (skip libur & off) */
    public function approve(BusinessTrip $bt, int $approverUserId): void
    {
        $this->compute($bt);

        $bt->status = 'approved';
        $bt->approver_id = $approverUserId;
        $bt->approved_at = now();
        $bt->save();

        $emp = Employee::with('workGroup')->findOrFail($bt->employee_id);
        $mask = (int)($emp->workGroup?->work_days_mask ?? 0);
        $codeId = PresenceCode::where('code', 'DLK')->value('id');

        $period = CarbonPeriod::create($bt->start_date, $bt->end_date);
        foreach ($period as $day) {
            // Skip tanggal libur
            if (Holiday::whereDate('date', $day->toDateString())->exists()) continue;

            // Hanya hari kerja sesuai mask
            $bit = [1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16, 6 => 32, 7 => 64][$day->dayOfWeekIso] ?? 0;
            if (($mask & $bit) !== $bit) continue;

            $p = Presence::firstOrNew(['employee_id' => $emp->id, 'date' => $day->toDateString()]);
            // jika sudah ada CI/CO, biarkan (anggap tetap kerja)
            if ($p->exists && ($p->check_in_at || $p->check_out_at)) continue;

            $p->status_code_id = $codeId;
            $p->remarks = 'Dinas Luar Kota';
            $p->save();
        }
    }

    public function reject(BusinessTrip $bt, int $approverUserId): void
    {
        $bt->status = 'rejected';
        $bt->approver_id = $approverUserId;
        $bt->approved_at = null;
        $bt->save();
    }
}
