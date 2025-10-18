<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BusinessTripRequest extends FormRequest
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
            'rate_id'            => ['required', 'exists:business_trip_rates,id'],
            'start_date'         => ['required', 'date'],
            'end_date'           => ['required', 'date', 'after_or_equal:start_date'],
            'destination'        => ['required', 'string', 'max:120'],
            'purpose'            => ['nullable', 'string', 'max:200'],
            'use_office_vehicle' => ['nullable', 'boolean'],
            'hotel_nights'       => ['nullable', 'integer', 'min:0'],
            'hotel_amount'       => ['nullable', 'numeric', 'min:0'],
            'attachment'         => ['nullable', 'file', 'max:8192'],
            'employee_id'        => ['nullable', 'exists:employees,id'], // untuk admin/hr memilih karyawan lain
        ];
    }
}
