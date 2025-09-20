<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CityRequest extends FormRequest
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
        $id = $this->route('city')?->id;

        return [
            'name'     => ['required', 'string', 'max:100'],
            'province' => [
                'required',
                'string',
                'max:100',
                // unik gabungan: (name, province)
                Rule::unique('cities')->where(function ($q) {
                    return $q->where('name', $this->input('name'));
                })->ignore($id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Nama kota wajib diisi.',
            'province.required' => 'Provinsi wajib diisi.',
            'province.unique'   => 'Kota dengan provinsi tersebut sudah ada.',
        ];
    }
}
