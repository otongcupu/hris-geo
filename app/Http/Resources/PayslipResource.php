<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayslipResource extends JsonResource
{
    public function __construct($resource, private bool $includeItems = false)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Asumsi kolom sudah ada sesuai model Payslip yang kita buat sebelumnya
        $period = $this->whenLoaded('period');

        $base = [
            'id'            => $this->id,
            'period'        => $period ? [
                'id'         => $period->id,
                'code'       => $period->code,
                'start_date' => (string) $period->start_date,
                'end_date'   => (string) $period->end_date,
                'pay_date'   => optional($period->pay_date)->toDateString(),
            ] : null,
            'employee_id'   => (int) $this->employee_id,
            'nik'           => (string) ($this->nik ?? $this->employee->nik ?? ''),
            'employee_name' => (string) ($this->employee_name ?? $this->employee->full_name ?? ''),
            'position'      => (string) ($this->position ?? $this->employee->position ?? ''),

            // Ringkasan angka
            'work_days'     => (int) ($this->work_days ?? 30),
            'absent_days'   => (int) ($this->absent_days ?? 0),
            'late_count'    => (int) ($this->late_count ?? 0),

            'gross'         => (float) ($this->total_earnings ?? 0),
            'deductions'    => (float) ($this->total_deductions ?? 0),
            'net'           => (float) ($this->net_pay ?? 0),
        ];

        if (! $this->includeItems) {
            return $base;
        }

        // Filter item yang show_on_payslip = true agar UI Flutter langsung siap render
        $items = $this->items
            ->filter(fn($i) => (bool) $i->show_on_payslip)
            ->values()
            ->map(fn($i) => [
                'id'        => $i->id,
                'code'      => $i->code,      // e.g. BASIC, GRADE_ALLOW, LATE_FINE, OVERTIME, etc.
                'label'     => $i->label,
                'amount'    => (float) $i->amount,
                'is_earning' => (bool) $i->is_earning,
            ]);

        $base['items'] = $items;
        return $base;
    }
}
