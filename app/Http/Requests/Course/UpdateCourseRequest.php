<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $courseId = $this->route('course')?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('courses', 'code')->ignore($courseId)],
            'description' => ['nullable', 'string'],
            'semester' => ['sometimes', 'required', 'string', 'max:20'],
            'status' => ['sometimes', 'in:active,archived'],
            'lecturer_id' => [
                'sometimes',
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!($this->user()?->isAdmin() ?? false) || $value === null || filter_var($value, FILTER_VALIDATE_INT) === false) {
                        return;
                    }

                    $lecturer = User::with('role')->find((int) $value);
                    if (!$lecturer || !$lecturer->isLecturer()) {
                        $fail('Người được phân công phụ trách khóa học phải có vai trò Giảng viên.');

                        return;
                    }

                    if ($lecturer->isLocked()) {
                        $fail('Không thể phân công khóa học cho tài khoản giảng viên đang bị khóa.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên khóa học không được để trống.',
            'code.required' => 'Mã khóa học không được để trống.',
            'code.unique' => 'Mã khóa học này đã tồn tại trong hệ thống.',
            'semester.required' => 'Học kỳ không được để trống.',
            'status.in' => 'Trạng thái khóa học phải là active hoặc archived.',
            'lecturer_id.integer' => 'Mã giảng viên phụ trách phải là số nguyên hợp lệ.',
        ];
    }
}
