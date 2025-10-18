<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    protected $fillable = [
        'period_id',
        'employee_id',

        // header snapshot
        'nik',
        'employee_name',
        'position',
        'work_location',
        'hire_date',
        'payroll_bank',
        'payroll_account',
        'work_days_default',
        'work_days_actual',

        // komponen melekat (manual)
        'basic_salary',
        'allow_grade',
        'allow_position',

        // komponen tidak melekat (manual per slip)
        'allow_operational',
        'allow_kos',
        'allow_bbm',
        'allow_other',
        'allow_facility',
        'allow_rapelan',

        // metrik kehadiran
        'late_count',
        'late_forgiven',
        'absent_days',
        'reducer_days',

        // lembur
        'ot_hours_effective',
        'ot_amount',

        // potongan otomatis
        'penalty_late',
        'deduction_absent',

        // potongan manual & bpjs
        'deduction_loan',
        'deduction_bpjs_kes',
        'deduction_bpjs_tk',
        'deduction_kigb',

        // total
        'gross_income',
        'total_deduction',
        'net_income',
    ];
    protected $casts = [
        'hire_date' => 'date',
        'work_days_default' => 'integer',
        'work_days_actual' => 'integer',
        'late_count' => 'integer',
        'late_forgiven' => 'integer',
        'absent_days' => 'integer',
        'reducer_days' => 'integer',
        'ot_hours_effective' => 'decimal:2',
        'basic_salary' => 'decimal:2', /* dst */
        'allow_grade'          => 'decimal:2',
        'allow_position'       => 'decimal:2',
        'allow_operational'    => 'decimal:2',
        'allow_kos'            => 'decimal:2',
        'allow_bbm'            => 'decimal:2',
        'allow_other'          => 'decimal:2',
        'allow_facility'       => 'decimal:2',
        'allow_rapelan'        => 'decimal:2',

        'ot_amount'            => 'decimal:2',
        'penalty_late'         => 'decimal:2',
        'deduction_absent'     => 'decimal:2',
        'deduction_loan'       => 'decimal:2',
        'deduction_bpjs_kes'   => 'decimal:2',
        'deduction_bpjs_tk'    => 'decimal:2',
        'deduction_kigb'       => 'decimal:2',

        'gross_income'         => 'decimal:2',
        'total_deduction'      => 'decimal:2',
        'net_income'           => 'decimal:2',
    ];
    public function period()
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id');
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function recalcTotals(): void
    {
        $gross =
            ($this->basic_salary + $this->allow_grade + $this->allow_position)
            + $this->allow_operational + $this->allow_kos + $this->allow_bbm
            + $this->allow_other + $this->allow_facility + $this->allow_rapelan
            + $this->ot_amount;

        $totalDed =
            $this->penalty_late + $this->deduction_absent + $this->deduction_loan
            + $this->deduction_bpjs_kes + $this->deduction_bpjs_tk + $this->deduction_kigb;

        $this->gross_income    = $gross;
        $this->total_deduction = $totalDed;
        $this->net_income      = $gross - $totalDed;
    }

    public function fillAndRecalc(array $data): self
    {
        $this->fill($data);
        $this->recalcTotals();
        return $this;
    }

    public function scopeForPeriod($query, int $periodId)
    {
        return $query->where('period_id', $periodId);
    }
}
