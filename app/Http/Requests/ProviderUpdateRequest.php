<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProviderUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('provider')?->user_id)],

            'short_name' => ['nullable', 'string', 'max:255'],

            'phone' => ['nullable', 'string', 'max:50'],

            'country_id' => ['nullable', 'uuid', 'exists:countries,id'],

            'state' => ['nullable', 'string', 'max:100'],

            'city_id' => [
                'nullable',
                'uuid',
                Rule::exists('cities', 'id')->where('country_id', $this->input('country_id')),
            ],

            'address' => ['nullable', 'string'],

            'campus_ids' => ['nullable', 'array'],
            'campus_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('university_campuses', 'id')],
        ];
    }
}
