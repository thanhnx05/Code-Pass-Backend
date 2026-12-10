<?php

namespace App\Http\Requests\Course;

use App\Http\Requests\Concerns\ValidatesListQuery;
use Illuminate\Foundation\Http\FormRequest;

class IndexCourseRequest extends FormRequest
{
    use ValidatesListQuery;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->listQueryRules(), [
            'status' => ['nullable', 'in:active,archived'],
            'semester' => ['nullable', 'string', 'max:20'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'status.in' => 'Trạng thái khóa học chỉ chấp nhận active hoặc archived.',
            'semester.string' => 'Học kỳ phải là chuỗi ký tự.',
            'semester.max' => 'Học kỳ không được vượt quá 20 ký tự.',
        ]);
    }
}
