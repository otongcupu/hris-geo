<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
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
        $id = $this->route('employee')?->id;

        return [
            'nik'   => ['required', 'string', 'max:30', Rule::unique('employees', 'nik')->ignore($id)],
            'full_name' => ['required', 'string', 'max:100'],
            'dob'   => ['required', 'date'],
            'gender' => ['required', 'in:M,F'],

            'division_id' => ['required', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:100'], // ← tambah
            'city_id'     => ['required', 'exists:cities,id'],
            'default_location_id' => ['required', 'exists:locations,id'],
            'allowed_location_ids' => ['sometimes', 'array'],
            'allowed_location_ids.*' => ['integer', 'exists:locations,id'],
            'work_group_id' => ['required', 'exists:work_groups,id'],
            'work_shift_id' => ['required', 'exists:work_shifts,id'],

            'hire_date' => ['required', 'date'],
            'fire_date' => ['nullable', 'date', 'after_or_equal:hire_date'],
            'employment_status' => ['required', 'in:active,resign'],

            'photo' => ['nullable', 'image', 'max:4096'], // 4MB
            // opsi login
            'create_login' => ['nullable', 'boolean'],
            'reset_password_to_dob' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.unique' => 'NIK sudah digunakan.',
            'fire_date.after_or_equal' => 'Tanggal resign tidak boleh sebelum hire date.',
        ];
    }
}
