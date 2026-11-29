<?php

namespace App\Http\Requests\Student;

use App\Models\student\StudentEmail;
use App\Models\student\StudentPhone;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHlaEnglishProficiencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        foreach (['email', 'phone'] as $field) {
            if (filled($this->user()?->{$field}) || blank($this->input($field))) {
                $this->request->remove($field);
            }
        }

        foreach (['target_score', 'notes'] as $field) {
            if (blank($this->input($field))) {
                $this->request->remove($field);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'gender' => ['required', 'string', Rule::in(['Male', 'Female', 'Other'])],
            'email' => [
                'sometimes', 'required', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
                function ($attribute, $value, $fail) {
                    if (StudentEmail::query()->where('email', $value)->exists()) {
                        $fail('This email address is already in use.');
                    }
                },
            ],
            'phone' => [
                'sometimes', 'required', 'string', 'max:20',
                Rule::unique('users', 'phone')->ignore($this->user()?->id),
                function ($attribute, $value, $fail) {
                    if (StudentPhone::query()->where('phone', $value)->exists()) {
                        $fail('This phone number is already in use.');
                    }
                },
            ],
            'alt_phone' => ['sometimes', 'nullable', 'array', 'max:2'],
            'alt_phone.*.value' => [
                'sometimes', 'nullable', 'string', 'max:20',
                function ($attribute, $value, $fail) {
                    if (blank($value)) {
                        return;
                    }

                    $slot = (int) (explode('.', $attribute)[1] ?? 0);
                    $existingId = $this->user()?->student?->phones()
                        ->where('sort_order', $slot)->value('id');
                    $conflict = StudentPhone::query()->where('phone', $value)
                        ->when($existingId, fn ($query) => $query->where('id', '!=', $existingId))
                        ->exists();

                    if ($conflict || User::query()->where('phone', $value)->exists()) {
                        $fail('This phone number is already in use.');
                    }
                },
            ],
            'alt_phone.*.is_whatsapp' => ['sometimes', 'boolean'],
            'alt_email' => ['sometimes', 'nullable', 'array', 'max:2'],
            'alt_email.*' => [
                'sometimes', 'nullable', 'email', 'max:191',
                function ($attribute, $value, $fail) {
                    if (blank($value)) {
                        return;
                    }

                    $slot = (int) (explode('.', $attribute)[1] ?? 0);
                    $existingId = $this->user()?->student?->emails()
                        ->where('sort_order', $slot)->value('id');
                    $conflict = StudentEmail::query()->where('email', $value)
                        ->when($existingId, fn ($query) => $query->where('id', '!=', $existingId))
                        ->exists();

                    if ($conflict || User::query()->where('email', $value)->exists()) {
                        $fail('This email address is already in use.');
                    }
                },
            ],
            'test_type' => ['required', 'string', Rule::in([
                'IELTS Academic', 'IELTS General', 'PTE Academic', 'TOEFL iBT',
                'Duolingo English Test', 'Spoken & Phonetics',
            ])],
            'class_mode' => ['required', 'string', Rule::in([
                'In-Person Campus Batch', 'Live Online Classes', '1-on-1 Crash Course',
            ])],
            'target_score' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999.99'],
            'exam_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
