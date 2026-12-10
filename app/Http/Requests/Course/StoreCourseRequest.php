<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Course::class) ?? false;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:courses,code'],
            'description' => ['nullable', 'string'],
            'semester' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên khóa học không được để trống.',
            'name.max' => 'Tên khóa học không được vượt quá 255 ký tự.',
            'code.required' => 'Mã khóa học không được để trống.',
            'code.max' => 'Mã khóa học không được vượt quá 20 ký tự.',
            'code.unique' => 'Mã khóa học này đã tồn tại trong hệ thống.',
            'semester.required' => 'Học kỳ không được để trống.',
            'semester.max' => 'Học kỳ không được vượt quá 20 ký tự.',
        ];
    }
}
