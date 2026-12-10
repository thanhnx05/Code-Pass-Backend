<?php

namespace App\Http\Requests\Course;

use App\Http\Requests\Concerns\ValidatesListQuery;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class IndexCourseInvitationRequest extends FormRequest
{
    use ValidatesListQuery;

    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('generateInvitation', $course) ?? false);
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
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'is_active.boolean' => 'Trạng thái mã mời (is_active) phải là giá trị boolean (true/false hoặc 1/0).',
        ]);
    }
}
