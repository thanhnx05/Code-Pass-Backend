<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'lecturer_id' => [
                Rule::requiredIf(fn (): bool => $this->user()?->isAdmin() ?? false),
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
            'name.max' => 'Tên khóa học không được vượt quá 255 ký tự.',
            'code.required' => 'Mã khóa học không được để trống.',
            'code.max' => 'Mã khóa học không được vượt quá 20 ký tự.',
            'code.unique' => 'Mã khóa học này đã tồn tại trong hệ thống.',
            'semester.required' => 'Học kỳ không được để trống.',
            'semester.max' => 'Học kỳ không được vượt quá 20 ký tự.',
            'lecturer_id.required' => 'Vui lòng chọn giảng viên phụ trách khóa học.',
            'lecturer_id.integer' => 'Mã giảng viên phụ trách phải là số nguyên hợp lệ.',
        ];
    }
}
