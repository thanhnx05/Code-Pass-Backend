<?php

namespace App\Http\Requests\Assignment;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $courseId = $this->input('course_id');
        if ($courseId) {
            $course = Course::find($courseId);
            if ($course) {
                return $this->user()?->can('create', [Assignment::class, $course]) ?? false;
            }
        }

        return $this->user()?->can('create', Assignment::class) ?? false;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'language_id' => ['required', 'integer'],
            'language_name' => ['required', 'string', 'max:50'],
            'max_score' => ['nullable', 'integer', 'min:1'],
            'time_limit' => ['nullable', 'integer', 'min:100'],
            'memory_limit' => ['nullable', 'integer', 'min:1024'],
            'max_submissions' => ['nullable', 'integer', 'min:1'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'status' => ['nullable', 'in:draft,published,closed'],
            'plagiarism_check' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Vui lòng chọn khóa học cho bài tập.',
            'course_id.exists' => 'Khóa học không tồn tại.',
            'title.required' => 'Tiêu đề bài tập không được để trống.',
            'description.required' => 'Mô tả đề bài không được để trống.',
            'language_id.required' => 'Vui lòng chọn mã ngôn ngữ lập trình.',
            'language_name.required' => 'Vui lòng nhập tên ngôn ngữ lập trình.',
            'start_time.required' => 'Vui lòng chọn thời gian bắt đầu.',
            'end_time.required' => 'Vui lòng chọn thời gian kết thúc (deadline).',
            'end_time.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            'status.in' => 'Trạng thái bài tập phải là draft, published hoặc closed.',
        ];
    }
}
