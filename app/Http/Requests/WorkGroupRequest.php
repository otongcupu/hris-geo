<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    // Konversi array 'days[]' => work_days_mask (jumlahkan bit)
    protected function prepareForValidation(): void
    {
        $days = array_map('intval', (array) $this->input('days', []));
        $mask = array_sum($days);
        $this->merge(['work_days_mask' => $mask]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('work_group')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('work_groups', 'name')->ignore($id),
            ],
            // minimal 1 hari terpilih, 0 < mask <= 127
            'work_days_mask' => ['required', 'integer', 'min:1', 'max:127'],
            // optional: pastikan setiap nilai days valid (1,2,4,8,16,32,64)
            'days' => ['array'],
            'days.*' => ['in:1,2,4,8,16,32,64'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama work group wajib diisi.',
            'name.unique'   => 'Nama work group sudah ada.',
            'work_days_mask.min' => 'Pilih minimal satu hari kerja.',
        ];
    }
}
