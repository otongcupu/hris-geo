<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class LeaveRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type'       => ['required', Rule::in(['CT', 'CK'])],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'max:4096'],
        ];
    }
    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $type = $this->input('type');
            $start = Carbon::parse($this->input('start_date'));
            $today = today();

            // Aturan H-7 hanya utk CT
            if ($type === 'CT') {
                $min = $today->copy()->addDays(7);
                if ($start->lt($min)) {
                    $v->errors()->add('start_date', 'Cuti Tahunan harus diajukan minimal H-7.');
                }
            }

            // Cek overlap pengajuan approve yang sudah ada
            $empId = optional($this->user()->employee)->id;
            if ($empId) {
                $end = Carbon::parse($this->input('end_date'));
                $exists = \App\Models\LeaveRequest::where('employee_id', $empId)
                    ->where('status', 'approved')
                    ->where(function ($q) use ($start, $end) {
                        $q->whereBetween('start_date', [$start, $end])
                            ->orWhereBetween('end_date',   [$start, $end])
                            ->orWhere(function ($w) use ($start, $end) {
                                $w->where('start_date', '<=', $start)->where('end_date', '>=', $end);
                            });
                    })->exists();
                if ($exists) {
                    $v->errors()->add('start_date', 'Rentang tanggal bertabrakan dengan cuti disetujui sebelumnya.');
                }
            }
        });
    }
}
