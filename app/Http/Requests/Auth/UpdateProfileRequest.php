<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'avatar' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'student_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'student_id')->ignore($userId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Họ và tên không được để trống.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'avatar.string' => 'Trường avatar chỉ nhận chuỗi đường dẫn URL (vui lòng gọi API upload file trước để lấy URL).',
            'avatar.url' => 'Trường avatar phải là một đường dẫn URL hợp lệ (http hoặc https).',
            'avatar.max' => 'Đường dẫn URL ảnh đại diện không được vượt quá 255 ký tự.',
            'bio.string' => 'Tiểu sử phải là chuỗi ký tự.',
            'bio.max' => 'Tiểu sử không được vượt quá 2000 ký tự.',
            'student_id.max' => 'Mã số sinh viên không được vượt quá 20 ký tự.',
            'student_id.unique' => 'Mã số sinh viên này đã được sử dụng bởi tài khoản khác.',
        ];
    }
}
