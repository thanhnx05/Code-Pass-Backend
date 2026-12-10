<?php

namespace App\Http\Requests\Assignment;

use App\Models\Assignment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof Assignment
            && ($this->user()?->can('update', $assignment) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Assignment|null $assignment */
        $assignment = $this->route('assignment');
        $startTimeReference = $this->input('start_time') ?? $assignment?->start_time?->toDateTimeString();

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'language_id' => ['sometimes', 'required', 'integer'],
            'language_name' => ['sometimes', 'required', 'string', 'max:50'],
            'max_score' => ['nullable', 'integer', 'min:1'],
            'time_limit' => ['nullable', 'integer', 'min:100'],
            'memory_limit' => ['nullable', 'integer', 'min:1024'],
            'max_submissions' => ['nullable', 'integer', 'min:1'],
            'start_time' => ['sometimes', 'required', 'date'],
            'end_time' => array_filter([
                'sometimes',
                'required',
                'date',
                $startTimeReference ? 'after:' . $startTimeReference : null,
            ]),
            'status' => ['sometimes', 'in:draft,published,closed'],
            'plagiarism_check' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Tiêu đề bài tập không được để trống.',
            'description.required' => 'Mô tả đề bài không được để trống.',
            'end_time.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            'status.in' => 'Trạng thái bài tập phải là draft, published hoặc closed.',
        ];
    }
}
