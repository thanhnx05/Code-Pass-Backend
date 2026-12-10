<?php

namespace App\Http\Requests\Submission;

use App\Http\Requests\Concerns\ValidatesListQuery;
use Illuminate\Foundation\Http\FormRequest;

class IndexSubmissionRequest extends FormRequest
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
            'assignment_id' => ['nullable', 'integer', 'min:1'],
            'course_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:pending,running,accepted,wrong_answer,partial,error'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'assignment_id.integer' => 'Mã bài tập (assignment_id) phải là số nguyên.',
            'assignment_id.min' => 'Mã bài tập (assignment_id) không hợp lệ.',
            'course_id.integer' => 'Mã khóa học (course_id) phải là số nguyên.',
            'course_id.min' => 'Mã khóa học (course_id) không hợp lệ.',
            'status.in' => 'Trạng thái bài nộp chỉ chấp nhận: pending, running, accepted, wrong_answer, partial hoặc error.',
        ]);
    }
}
