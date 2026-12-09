<?php

namespace App\Http\Requests\Auth\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesPasswordConfirmation
{
    /**
     * Kiểm tra chặt chẽ trường confirmpassword khớp chính xác với password.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $password = $this->input('password');
            if ($password === null || $password === '') {
                return;
            }

            $confirm = $this->input('confirmpassword');
            if ($confirm === null || $confirm === '') {
                return;
            }

            if ((string) $confirm !== (string) $password) {
                $validator->errors()->add('confirmpassword', 'Mật khẩu xác nhận không khớp.');
            }
        });
    }
}
