<?php

namespace App\Http\Requests\HR\Leave;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeaveApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => [
                'nullable',
                'integer',
                'exists:employees,id',
            ],

            'leave_type_id' => [
                'required',
                'integer',
                'exists:leave_types,id',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'is_half_day' => [
                'nullable',
                'boolean',
            ],

            'half_day_type' => [
                Rule::requiredIf(fn() => $this->boolean('is_half_day')),
                'nullable',
                Rule::in(['first_half', 'second_half']),
            ],

            'reason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],

            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx',
                'max:5120', // 5 MB
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if (
                $this->boolean('is_half_day') &&
                $startDate &&
                $endDate &&
                $startDate !== $endDate
            ) {
                $validator->errors()->add(
                    'end_date',
                    'Half-day leave must be for a single date.'
                );
            }

            if (
                ! $this->boolean('is_half_day') &&
                $this->filled('half_day_type')
            ) {
                $validator->errors()->add(
                    'half_day_type',
                    'Half-day type is not required for full-day leave.'
                );
            }

            if (
                $this->isMethod('post') &&
                $this->user()?->can('leave-application.manage') &&
                ! $this->filled('employee_id')
            ) {
                $validator->errors()->add(
                    'employee_id',
                    'Please select the employee this leave is for.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'leave_type_id.required' => 'Please select a leave type.',
            'leave_type_id.exists' => 'The selected leave type is invalid.',

            'start_date.required' => 'Please select a leave start date.',
            'end_date.required' => 'Please select a leave end date.',
            'end_date.after_or_equal' => 'The end date must be after or equal to the start date.',

            'half_day_type.required' => 'Please select first half or second half.',
            'half_day_type.in' => 'Please select a valid half-day option.',

            'reason.required' => 'Please provide a reason for your leave.',
            'reason.min' => 'The reason must be at least 10 characters.',
            'reason.max' => 'The reason cannot exceed 2000 characters.',

            'attachment.mimes' => 'Attachment must be a PDF, image, or Word document.',
            'attachment.max' => 'Attachment size cannot exceed 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'employee_id' => 'employee',
            'leave_type_id' => 'leave type',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'half_day_type' => 'half-day type',
            'attachment' => 'attachment',
        ];
    }
}
