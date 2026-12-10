<?php

namespace App\Http\Requests\TestCase;

use App\Models\Assignment;
use App\Models\TestCase;
use Illuminate\Foundation\Http\FormRequest;

class StoreTestCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof Assignment
            && ($this->user()?->can('create', [TestCase::class, $assignment]) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'input' => ['required', 'string'],
            'expected_output' => ['required', 'string'],
            'score' => ['required', 'integer', 'min:1'],
            'is_sample' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'input.required' => 'Dữ liệu đầu vào (input) không được để trống.',
            'expected_output.required' => 'Kết quả mong đợi (expected_output) không được để trống.',
            'score.required' => 'Điểm của test case không được để trống.',
            'score.integer' => 'Điểm của test case phải là số nguyên.',
            'score.min' => 'Điểm của test case phải lớn hơn hoặc bằng 1.',
        ];
    }
}
