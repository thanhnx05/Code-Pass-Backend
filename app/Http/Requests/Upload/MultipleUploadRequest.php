<?php

namespace App\Http\Requests\Upload;

use Illuminate\Foundation\Http\FormRequest;

class MultipleUploadRequest extends FormRequest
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
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => [
                'required',
                'file',
                'mimes:jpeg,png,jpg,gif,webp,svg,pdf,txt,zip',
                'max:5120', // Tối đa 5MB mỗi file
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
            'files.required' => 'Vui lòng chọn ít nhất một tệp tin để tải lên.',
            'files.array' => 'Trường files phải là danh sách các tệp tin (files[]).',
            'files.min' => 'Vui lòng tải lên ít nhất 1 tệp tin.',
            'files.max' => 'Chỉ được tải lên tối đa 10 tệp tin trong một lần.',
            'files.*.file' => 'Mỗi phần tử trong danh sách phải là tệp tin hợp lệ.',
            'files.*.mimes' => 'Có tệp không đúng định dạng hỗ trợ (chỉ chấp nhận: jpeg, png, jpg, gif, webp, svg, pdf, txt, zip).',
            'files.*.max' => 'Mỗi tệp tin không được vượt quá 5MB.',
            'folder.regex' => 'Tên thư mục lưu trữ chỉ được chứa chữ cái, chữ số, dấu gạch ngang và gạch dưới.',
        ];
    }
}
