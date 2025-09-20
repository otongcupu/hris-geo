<?php

namespace App\Services;

use App\Models\{PayrollPeriod, Payslip, Employee, Presence};
use Illuminate\Support\Facades\DB;

class PayrollService
{
    // konfigurasi (bisa dipindah ke DB/setting)
    const OVERTIME_DIVISOR = 173;
    const LATE_PENALTY_STEPS = [25_000, 25_000, 25_000, 50_000, 50_000, 100_000, 100_000, 100_000, 100_000, 100_000]; // >10 → 200k/kejadian
    const LATE_PENALTY_AFTER_10 = 200_000;
    const LATE_FORGIVE_MAX = 2;

    // BPJS (placeholders, bisa kamu ubah di .env/setting)
    const BPJS_KES_RATE_EMP = 0.01;    // 1% karyawan
    const BPJS_KES_CAP      = 12_000_000; // contoh cap
    const BPJS_TK_RATE_EMP  = 0.02;    // mis. JHT+JP (sesuaikan kebijakan)
    const BPJS_TK_CAP       = 12_000_000; // contoh cap

    public function generatePeriod(string $label, \DateTimeInterface $start, \DateTimeInterface $end, ?\DateTimeInterface $payDate, int $creatorId): PayrollPeriod
    {
        return DB::transaction(function () use ($label, $start, $end, $payDate, $creatorId) {
            $period = \App\Models\PayrollPeriod::create([
                'label' => $label,
                'start_date' => $start,
                'end_date' => $end,
                'pay_date' => $payDate,
                'created_by' => $creatorId
            ]);

            // Ambil karyawan aktif
            $employees = \App\Models\Employee::with(['division', 'location'])->where('status', 'active')->get();

            foreach ($employees as $emp) {
                $this->buildDraftPayslip($period, $emp);
            }
            return $period;
        });
    }

    public function buildDraftPayslip(PayrollPeriod $period, \App\Models\Employee $emp): Payslip
    {
        $basic = (float)($emp->basic_salary ?? 0);
        $grade = (float)($emp->allow_grade ?? 0);
        $pos   = (float)($emp->allow_position ?? 0);

        // Summary presences untuk periode
        $prs = Presence::where('employee_id', $emp->id)
            ->whereBetween('date', [$period->start_date, $period->end_date])
            ->with('status')
            ->get();

        // Hitung metrik:
        $statusCode = fn($code) => $prs->where(fn($p) => $p->status?->code === $code);

        $mk   = $statusCode('MK')->count();
        $ctd  = $statusCode('CTD')->count();
        $sd   = $statusCode('SD')->count();
        $ct   = $statusCode('CT')->count();
        $ck   = $statusCode('CK')->count();
        $dlk  = $statusCode('DLK')->count();

        // Telat = DT + TCK + TCM; PA tidak dihitung
        $lateRaw = $statusCode('DT')->count() + $statusCode('TCK')->count() + $statusCode('TCM')->count();
        $idtfree = min(self::LATE_FORGIVE_MAX, $statusCode('IDT')->count());
        $late    = max(0, $lateRaw - $idtfree);

        // Hari kerja aktual = 30 - (MK+CTD+SD+CT+CK+DLK)
        $reducerDays = $mk + $ctd + $sd + $ct + $ck + $dlk;
        $workDaysDefault = 30;
        $workDaysActual  = max(0, $workDaysDefault - $reducerDays);

        // Potongan absen → (basic+grade+pos)/30 * (MK+CTD)
        $dailyBase = ($basic + $grade + $pos) / 30.0;
        $dedAbsent = $dailyBase * ($mk + $ctd);

        // Denda keterlambatan bertingkat (PA tidak dihitung, sudah dikecualikan)
        $penaltyLate = $this->calcLatePenalty($late);

        // Lembur: ambil jam approved (implementasikan query sesuai tabel lemburmu)
        [$otEffHours, $otAmount] = $this->computeOvertime($emp->id, $period, $basic + $grade + $pos);

        // BPJS
        $bpjsKesBase = min($basic + $grade + $pos, self::BPJS_KES_CAP);
        $bpjsKesEmp  = round($bpjsKesBase * self::BPJS_KES_RATE_EMP);

        $bpjsTkBase  = min($basic + $grade + $pos, self::BPJS_TK_CAP);
        $bpjsTkEmp   = round($bpjsTkBase * self::BPJS_TK_RATE_EMP);

        // Default komponen tidak melekat = 0 (nanti HR isi manual di edit slip)
        $allowOp = $allowKos = $allowBBM = $allowOther = $allowFacility = $rapelan = 0;
        $dedLoan = $dedKigb = 0;

        // Totals
        $gross = ($basic + $grade + $pos)
            + $allowOp + $allowKos + $allowBBM + $allowOther + $allowFacility + $rapelan
            + $otAmount;
        $totalDed = $penaltyLate + $dedAbsent + $dedLoan + $bpjsKesEmp + $bpjsTkEmp + $dedKigb;
        $net   = $gross - $totalDed;

        return Payslip::updateOrCreate(
            ['period_id' => $period->id, 'employee_id' => $emp->id],
            [
                'nik' => $emp->nik,
                'employee_name' => $emp->full_name,
                'position' => $emp->position ?? null,
                'work_location' => $emp->location?->name,
                'hire_date' => $emp->hire_date,
                'payroll_bank' => $emp->payroll_bank ?? null,
                'payroll_account' => $emp->payroll_account ?? null,
                'work_days_default' => $workDaysDefault,
                'work_days_actual' => $workDaysActual,

                'basic_salary' => $basic,
                'allow_grade' => $grade,
                'allow_position' => $pos,

                'allow_operational' => $allowOp,
                'allow_kos' => $allowKos,
                'allow_bbm' => $allowBBM,
                'allow_other' => $allowOther,
                'allow_facility' => $allowFacility,
                'allow_rapelan' => $rapelan,

                'late_count' => $late,
                'late_forgiven' => $idtfree,
                'absent_days' => ($mk + $ctd),
                'reducer_days' => $reducerDays,
                'ot_hours_effective' => $otEffHours,
                'ot_amount' => $otAmount,
                'penalty_late' => $penaltyLate,
                'deduction_absent' => $dedAbsent,
                'deduction_loan' => $dedLoan,
                'deduction_bpjs_kes' => $bpjsKesEmp,
                'deduction_bpjs_tk' => $bpjsTkEmp,
                'deduction_kigb' => $dedKigb,

                'gross_income' => $gross,
                'total_deduction' => $totalDed,
                'net_income' => $net,
            ]
        );
    }

    private function calcLatePenalty(int $lateCount): int
    {
        if ($lateCount <= 0) return 0;
        $tiers = self::LATE_PENALTY_STEPS;
        $sum = 0;
        for ($i = 1; $i <= $lateCount; $i++) {
            $sum += $tiers[$i - 1] ?? self::LATE_PENALTY_AFTER_10;
        }
        return $sum;
    }

    private function computeOvertime(int $employeeId, \App\Models\PayrollPeriod $period, float $baseForOT): array
    {
        // contoh asumsi tabel: overtime_requests (employee_id, date, start_time, end_time, is_holiday, status)
        $rows = DB::table('overtime_requests')
            ->select('date', 'start_at', 'end_at', 'day_type')
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereBetween('date', [$period->start_date, $period->end_date])
            ->get();

        $effHours = 0.0;
        foreach ($rows as $r) {
            $start = \Carbon\Carbon::parse($r->date . ' ' . $r->start_time);
            $end   = \Carbon\Carbon::parse($r->date . ' ' . $r->end_time);
            $hours = max(0, $end->floatDiffInHours($start));
            $mult  = $r->is_holiday ? 2.0 : 1.5;
            $effHours += $hours * $mult;
        }
        $amount = ($effHours / self::OVERTIME_DIVISOR) * $baseForOT;
        return [round($effHours, 2), round($amount)];
    }
}
