<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Required fields
            'university_id' => [
                'required',
                'uuid',
                'exists:universities,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            // Optional fields
            'campus_ids' => ['nullable', 'array'],

            'campus_ids.*' => [
                'uuid',
                Rule::exists('university_campuses', 'id')
                    ->where('university_id', $this->input('university_id')),
            ],

            'category_id' => [
                'nullable',
                'integer',
                'exists:course_categories,id',
            ],

            'code' => [
                'nullable',
                'string',
                'max:255',
                'unique:courses,code',
            ],

            'degree_level' => ['nullable', 'string', 'max:50'],

            'duration_months' => ['nullable', 'integer', 'min:1', 'max:1200'],

            'tuition_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],

            'currency' => ['nullable', 'string', 'size:3'],

            'application_fee' => ['nullable', 'numeric', 'min:0'],

            'ielts_overall' => ['nullable', 'numeric', 'min:0', 'max:9'],

            'toefl_overall' => ['nullable', 'integer', 'min:0', 'max:120'],

            'pte_overall' => ['nullable', 'integer', 'min:0', 'max:90'],

            'english_requirement_text' => ['nullable', 'string', 'max:255'],

            'gpa_requirement' => ['nullable', 'numeric', 'min:0', 'max:10'],

            'entry_requirements' => ['nullable', 'array'],
            'entry_requirements.*' => ['nullable', 'string', 'max:1000'],

            'outcomes' => ['nullable', 'array'],
            'outcomes.*' => ['nullable', 'string', 'max:1000'],

            'overview' => ['nullable', 'string'],

            // Optional boolean fields
            'is_featured' => ['nullable', 'boolean'],
            'is_scholarship_available' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['entry_requirements', 'outcomes'] as $field) {
            if (!$this->exists($field)) {
                continue;
            }

            $value = $this->input($field);

            if (is_string($value)) {
                $decoded = json_decode($value, true);

                $value = json_last_error() === JSON_ERROR_NONE && is_array($decoded)
                    ? $decoded
                    : preg_split('/\r\n|\r|\n/', $value);
            }

            if (!is_array($value)) {
                $value = [];
            }

            $data[$field] = array_values(array_filter(
                array_map(
                    fn($item) => is_string($item) ? trim($item) : '',
                    $value
                ),
                fn($item) => $item !== ''
            ));
        }

        if ($this->has('currency')) {
            $data['currency'] = strtoupper($this->input('currency') ?: 'USD');
        }

        foreach (['is_featured', 'is_scholarship_available', 'is_active'] as $field) {
            if ($this->exists($field)) {
                $data[$field] = $this->boolean($field);
            }
        }

        $this->merge($data);
    }

    public function messages(): array
    {
        return [
            'university_id.required' => 'Please select a university.',
            'university_id.uuid' => 'Selected university is invalid.',
            'university_id.exists' => 'Selected university does not exist.',

            'title.required' => 'Course name is required.',
            'title.max' => 'Course name cannot exceed 255 characters.',

            'campus_ids.*.uuid' => 'Selected campus is invalid.',
            'campus_ids.*.exists' => 'Selected campus must belong to the selected university.',

            'category_id.exists' => 'Selected category does not exist.',

            'code.unique' => 'This course code already exists.',

            'duration_months.integer' => 'Course duration must be a whole number.',
            'duration_months.min' => 'Course duration must be at least 1 month.',

            'tuition_fee.numeric' => 'Tuition fee must be a valid number.',
            'tuition_fee.min' => 'Tuition fee cannot be negative.',

            'currency.size' => 'Currency must contain exactly 3 characters.',

            'ielts_overall.numeric' => 'IELTS score must be a valid number.',
            'ielts_overall.max' => 'IELTS score cannot exceed 9.',

            'toefl_overall.integer' => 'TOEFL score must be a whole number.',
            'toefl_overall.max' => 'TOEFL score cannot exceed 120.',

            'pte_overall.integer' => 'PTE score must be a whole number.',
            'pte_overall.max' => 'PTE score cannot exceed 90.',

            'entry_requirements.array' => 'Entry requirements must be a list.',
            'entry_requirements.*.string' => 'Each entry requirement must be text.',

            'outcomes.array' => 'Course outcomes must be a list.',
            'outcomes.*.string' => 'Each course outcome must be text.',
        ];
    }

    public function attributes(): array
    {
        return [
            'university_id' => 'university',
            'campus_ids' => 'campuses',
            'category_id' => 'category',
            'title' => 'course name',
            'degree_level' => 'degree level',
            'duration_months' => 'duration',
            'tuition_fee' => 'tuition fee',
            'currency' => 'currency',
            'ielts_overall' => 'IELTS score',
            'toefl_overall' => 'TOEFL score',
            'pte_overall' => 'PTE score',
            'gpa_requirement' => 'GPA requirement',
            'entry_requirements' => 'entry requirements',
            'outcomes' => 'course outcomes',
        ];
    }
}
