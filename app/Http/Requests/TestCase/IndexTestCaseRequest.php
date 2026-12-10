<?php

namespace App\Http\Requests\TestCase;

use App\Http\Requests\Concerns\ValidatesListQuery;
use App\Models\Assignment;
use App\Models\TestCase;
use Illuminate\Foundation\Http\FormRequest;

class IndexTestCaseRequest extends FormRequest
{
    use ValidatesListQuery;

    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof Assignment
            && ($this->user()?->can('viewAny', [TestCase::class, $assignment]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_sample') && $this->query('is_sample') !== '' && $this->query('is_sample') !== null) {
            $parsed = filter_var($this->query('is_sample'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                $this->merge(['is_sample' => $parsed]);
            }
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->listQueryRules(), [
            'is_sample' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->listQueryMessages(), [
            'is_sample.boolean' => 'Bộ lọc test mẫu (is_sample) phải là giá trị boolean (true/false hoặc 1/0).',
        ]);
    }
}
