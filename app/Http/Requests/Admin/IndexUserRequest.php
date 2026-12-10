<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesListQuery;
use Illuminate\Foundation\Http\FormRequest;

class IndexUserRequest extends FormRequest
{
    use ValidatesListQuery;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_active') && $this->query('is_active') !== '' && $this->query('is_active') !== null) {
            $parsed = filter_var($this->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                $this->merge(['is_active' => $parsed]);
            }
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->listQueryRules(), [
            'role' => ['nullable', 'in:admin,lecturer,student'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'role.in' => 'Vai trò lọc chỉ chấp nhận admin, lecturer hoặc student.',
            'is_active.boolean' => 'Trạng thái kích hoạt (is_active) phải là giá trị boolean (true/false hoặc 1/0).',
        ]);
    }
}
