<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJudge0ConfigRequest extends FormRequest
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
            'judge0_api_url' => ['sometimes', 'required', 'url', 'max:255'],
            'judge0_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'default_cpu_time_limit' => ['sometimes', 'required', 'integer', 'min:100', 'max:15000'],
            'default_memory_limit' => ['sometimes', 'required', 'integer', 'min:16384', 'max:512000'],
            'max_submission_batch_size' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'polling_max_attempts' => ['sometimes', 'required', 'integer', 'min:5', 'max:60'],
            'polling_interval_ms' => ['sometimes', 'required', 'integer', 'min:100', 'max:2000'],
            'enable_per_process_limits' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'judge0_api_url.url' => 'Địa chỉ Judge0 API URL không đúng định dạng.',
            'default_cpu_time_limit.min' => 'Giới hạn thời gian CPU mặc định tối thiểu là 100ms.',
            'default_cpu_time_limit.max' => 'Giới hạn thời gian CPU mặc định tối đa là 15000ms.',
            'default_memory_limit.min' => 'Giới hạn bộ nhớ RAM mặc định tối thiểu là 16384 KB.',
            'default_memory_limit.max' => 'Giới hạn bộ nhớ RAM mặc định tối đa là 512000 KB.',
            'max_submission_batch_size.min' => 'Kích thước lô gửi Judge0 tối thiểu là 1.',
            'max_submission_batch_size.max' => 'Kích thước lô gửi Judge0 tối đa là 100.',
        ];
    }
}
