<?php

namespace App\Http\Requests\Upload;

use Illuminate\Foundation\Http\FormRequest;

class SingleUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:jpeg,png,jpg,gif,webp,svg,pdf,txt,zip',
                'max:5120', // Tối đa 5MB
            ],
            'folder' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Vui lòng chọn tệp tin cần tải lên.',
            'file.file' => 'Dữ liệu tải lên phải là một tệp tin hợp lệ.',
            'file.mimes' => 'Định dạng tệp không được hỗ trợ (chỉ chấp nhận: jpeg, png, jpg, gif, webp, svg, pdf, txt, zip).',
            'file.max' => 'Kích thước tệp không được vượt quá 5MB.',
            'folder.regex' => 'Tên thư mục lưu trữ chỉ được chứa chữ cái, chữ số, dấu gạch ngang và gạch dưới.',
        ];
    }
}
