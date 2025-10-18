<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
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
        $id = $this->route('location')?->id;

        return [
            'code'           => ['required', 'string', 'max:30', Rule::unique('locations', 'code')->ignore($id)],
            'name'           => ['required', 'string', 'max:100'],
            'city_id'        => ['required', 'exists:cities,id'],
            'lat'            => ['required', 'numeric', 'between:-90,90'],
            'lng'            => ['required', 'numeric', 'between:-180,180'],
            'radius_meters'  => ['required', 'integer', 'min:10', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required'  => 'Kode lokasi wajib diisi.',
            'code.unique'    => 'Kode lokasi sudah digunakan.',
            'city_id.required' => 'Kota wajib dipilih.',
            'lat.between'    => 'Latitude harus di antara -90 s.d 90.',
            'lng.between'    => 'Longitude harus di antara -180 s.d 180.',
            'radius_meters.min' => 'Radius minimal 10 meter.',
        ];
    }
}
