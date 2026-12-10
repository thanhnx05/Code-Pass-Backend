<?php

namespace App\Http\Requests\TestCase;

use App\Models\TestCase;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTestCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $testCase = $this->route('testCase');

        return $testCase instanceof TestCase
            && ($this->user()?->can('update', $testCase) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'input' => ['sometimes', 'required', 'string'],
            'expected_output' => ['sometimes', 'required', 'string'],
            'score' => ['sometimes', 'required', 'integer', 'min:1'],
            'is_sample' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'input.required' => 'Dữ liệu đầu vào (input) không được để trống.',
            'expected_output.required' => 'Kết quả mong đợi (expected_output) không được để trống.',
            'score.integer' => 'Điểm của test case phải là số nguyên.',
            'score.min' => 'Điểm của test case phải lớn hơn hoặc bằng 1.',
        ];
    }
}
