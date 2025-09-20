<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class HolidayRequest extends FormRequest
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
        $id = $this->route('holiday')?->id;

        return [
            'date' => [
                'required',
                'date',
                Rule::unique('holidays', 'date')->ignore($id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:HB,OF'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal wajib diisi.',
            'date.unique'   => 'Tanggal tersebut sudah terdaftar sebagai hari libur.',
            'type.in'       => 'Tipe harus HB (Hari Besar) atau OF (Libur).',
        ];
    }
}
