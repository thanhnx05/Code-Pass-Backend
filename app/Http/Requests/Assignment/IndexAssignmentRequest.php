<?php

namespace App\Http\Requests\Assignment;

use App\Http\Requests\Concerns\ValidatesListQuery;
use Illuminate\Foundation\Http\FormRequest;

class IndexAssignmentRequest extends FormRequest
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
            'course_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:draft,published,closed'],
            'language_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'course_id.integer' => 'Mã khóa học (course_id) phải là số nguyên.',
            'course_id.min' => 'Mã khóa học (course_id) không hợp lệ.',
            'status.in' => 'Trạng thái bài tập chỉ chấp nhận draft, published hoặc closed.',
            'language_id.integer' => 'Mã ngôn ngữ lập trình (language_id) phải là số nguyên.',
            'language_id.min' => 'Mã ngôn ngữ lập trình (language_id) không hợp lệ.',
        ]);
    }
}
