<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DailyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'days' => ['sometimes', 'integer', 'min:1', 'max:90'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return [
            'days.integer' => 'Số ngày thống kê phải là số nguyên.',
            'days.min' => 'Số ngày thống kê tối thiểu là 1.',
            'days.max' => 'Số ngày thống kê tối đa là 90.',
            'from.date_format' => 'Ngày bắt đầu (from) phải có định dạng YYYY-MM-DD.',
            'to.date_format' => 'Ngày kết thúc (to) phải có định dạng YYYY-MM-DD.',
            'to.after_or_equal' => 'Ngày kết thúc (to) phải lớn hơn hoặc bằng ngày bắt đầu (from).',
        ];
    }
}
