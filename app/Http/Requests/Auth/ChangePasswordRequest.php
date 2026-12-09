<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Auth\Concerns\ValidatesPasswordConfirmation;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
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
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'different:current_password'],
            'confirmpassword' => ['required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Mật khẩu mới không được để trống.',
            'password.min' => 'Mật khẩu mới phải có tối thiểu 6 ký tự.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
            'confirmpassword.required' => 'Vui lòng nhập lại mật khẩu xác nhận.',
            'confirmpassword.string' => 'Mật khẩu xác nhận phải là chuỗi ký tự.',
            'confirmpassword.same' => 'Mật khẩu xác nhận không khớp.',
        ];
    }
}
