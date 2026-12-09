<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Auth\Concerns\ValidatesPasswordConfirmation;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ValidatesPasswordConfirmation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'student_id' => ['sometimes', 'nullable', 'string', 'max:20', 'unique:users,student_id'],
            'password' => ['required', 'string', 'min:6'],
            'confirmpassword' => ['required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Họ và tên không được để trống.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'email.required' => 'Email không được để trống.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được đăng ký trong hệ thống.',
            'student_id.max' => 'Mã số sinh viên không được vượt quá 20 ký tự.',
            'student_id.unique' => 'Mã số sinh viên này đã được đăng ký trong hệ thống.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min' => 'Mật khẩu phải có tối thiểu 6 ký tự.',
            'confirmpassword.required' => 'Vui lòng nhập lại mật khẩu xác nhận.',
            'confirmpassword.string' => 'Mật khẩu xác nhận không hợp lệ.',
            'confirmpassword.same' => 'Mật khẩu xác nhận không khớp.',
        ];
    }
}
