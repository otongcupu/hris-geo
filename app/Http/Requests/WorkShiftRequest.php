<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkShiftRequest extends FormRequest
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
        $id = $this->route('work_shift')?->id;

        return [
            'name'       => ['required', 'string', 'max:50', Rule::unique('work_shifts', 'name')->ignore($id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $st = $this->input('start_time');
            $et = $this->input('end_time');
            // Pastikan end > start (hari yang sama)
            if ($st && $et && $st >= $et) {
                $v->errors()->add('end_time', 'End time harus lebih besar dari start time.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama shift wajib diisi.',
            'name.unique'   => 'Nama shift sudah ada.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required'   => 'Jam selesai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid (HH:MM).',
            'end_time.date_format'   => 'Format jam selesai tidak valid (HH:MM).',
        ];
    }
}
