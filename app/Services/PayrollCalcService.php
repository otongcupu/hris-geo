<?php

namespace App\Services;

use App\Models\Employee;
use Carbon\Carbon;

class PayrollCalcService
{
    public function __construct(
        private OvertimeService $ot,
        private WorkdayService $workday
    ) {}

    /**
     * Hitung amount untuk component "calculated".
     * $base = gaji pokok + tj_tetap1 (grading) + tj_tetap2 (jabatan)
     */
    public function compute(string $code, Employee $emp, Carbon $periodStart, Carbon $periodEnd, array $baseComponents): float
    {
        $baseIncome = ($baseComponents['BASIC'] ?? 0)
            + ($baseComponents['TJ_FUNGSIONAL'] ?? 0)
            + ($baseComponents['TJ_LAIN_TETAP'] ?? 0) // kalau kamu punya fixed allowance lain
            + ($baseComponents['TJ_JABATAN'] ?? 0)
            + ($baseComponents['TJ_TRANSPORT_TETAP'] ?? 0);

        return match ($code) {
            'OVERTIME'  => $this->overtimePay($emp, $periodStart, $periodEnd, $baseIncome),
            'POT_LATE'  => $this->latenessFine($emp, $periodStart, $periodEnd),
            'POT_MANGKIR' => $this->absenceDeduction($emp, $periodStart, $periodEnd, $baseIncome),
            'BPJS_KES'  => round($baseIncome * config('payroll.bpjs.kes_employee_rate', 0.01), 2),
            'BPJS_TK'   => round($baseIncome * config('payroll.bpjs.tk_employee_rate', 0.02), 2),
            'POT_PPH'   => 0, // placeholder: isi logika PPh nanti
            default     => 0,
        };
    }

    private function overtimePay(Employee $emp, Carbon $start, Carbon $end, float $baseIncome): float
    {
        $payableHours = \App\Models\OvertimeRequest::query()
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            ->whereBetween('start_at', [$start, $end])
            ->sum('payable_hours');

        $hourly = $baseIncome / 173;
        return round($payableHours * $hourly, 2);
    }

    private function latenessFine(Employee $emp, Carbon $start, Carbon $end): float
    {
        // Ambil jumlah terlambat (DT) + TCM + TCK selama periode
        $lateCount = \App\Models\Presence::query()
            ->where('employee_id', $emp->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status_code', ['DT', 'TCM', 'TCK'])
            ->count();

        $free = config('payroll.lateness.free_per_period', 2);
        $n = max(0, $lateCount - $free);

        $tiers = config('payroll.lateness.tiers', [1 => 25000, 2 => 25000, 3 => 25000, 4 => 50000, 5 => 50000, 6 => 100000, 7 => 100000, 8 => 100000, 9 => 100000, 10 => 100000, '>10' => 200000]);
        $sum = 0;
        $i = 1;
        while ($n > 0) {
            $sum += $tiers[$i] ?? $tiers['>10'];
            $n--;
            $i++;
        }
        return $sum;
    }

    private function absenceDeduction(Employee $emp, Carbon $start, Carbon $end, float $baseIncome): float
    {
        // Hanya MK & CTD yang hitung potongan harian
        $absentDays = \App\Models\Presence::query()
            ->where('employee_id', $emp->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status_code', ['MK', 'CTD'])
            ->count();

        $daily = $baseIncome / 30;
        return round($absentDays * $daily, 2);
    }
}
