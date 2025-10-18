<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessTripRateRequest extends FormRequest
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
        $id = $this->route('business_trip_rate')?->id;
        return [
            'name'            => ['required', 'string', 'max:80', Rule::unique('business_trip_rates', 'name')->ignore($id)],
            'daily_pocket'    => ['required', 'numeric', 'min:0'],
            'daily_meal'      => ['required', 'numeric', 'min:0'],
            'daily_transport' => ['required', 'numeric', 'min:0'],
            'hotel_cap'       => ['nullable', 'numeric', 'min:0'],
            'is_active'       => ['boolean'],
        ];
    }
}
