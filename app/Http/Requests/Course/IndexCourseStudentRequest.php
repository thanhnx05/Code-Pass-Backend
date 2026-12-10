<?php

namespace App\Http\Requests\Course;

use App\Http\Requests\Concerns\ValidatesListQuery;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class IndexCourseStudentRequest extends FormRequest
{
    use ValidatesListQuery;

    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('view', $course) ?? false);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->listQueryRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->listQueryMessages();
    }
}
