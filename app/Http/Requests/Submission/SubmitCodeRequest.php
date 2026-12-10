<?php

namespace App\Http\Requests\Submission;

use App\Models\Assignment;
use Illuminate\Foundation\Http\FormRequest;

class SubmitCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof Assignment
            && ($this->user()?->can('submit', $assignment) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_code' => ['required', 'string'],
            'language_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'source_code.required' => 'Vui lòng nhập mã nguồn (source_code) để nộp bài.',
            'language_id.integer' => 'Mã ngôn ngữ lập trình (language_id) phải là số nguyên.',
        ];
    }
}
