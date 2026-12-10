<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class GenerateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('generateInvitation', $course) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'max_uses.integer' => 'Số lượt sử dụng tối đa phải là số nguyên.',
            'max_uses.min' => 'Số lượt sử dụng tối đa phải lớn hơn hoặc bằng 1.',
            'expires_at.date' => 'Thời gian hết hạn không đúng định dạng ngày giờ.',
            'expires_at.after' => 'Thời gian hết hạn phải nằm trong tương lai.',
        ];
    }
}
