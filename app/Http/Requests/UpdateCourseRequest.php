<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

  public function rules(): array
    {
        $course = $this->route('course');

        $courseId = is_object($course)
            ? $course->getKey()
            : $course;

        return array_merge(parent::rules(), [
            'code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('courses', 'code')->ignore($courseId),
            ],
        ]);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // On update, do not force omitted status fields to true/false.
        // This preserves existing values during partial updates.
        $data = [];

        foreach (['is_featured', 'is_scholarship_available', 'is_active'] as $field) {
            if ($this->exists($field)) {
                $data[$field] = $this->boolean($field);
            }
        }

        if ($data) {
            $this->merge($data);
        }
    }
}
