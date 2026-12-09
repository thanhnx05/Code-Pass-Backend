<?php

namespace App\Http\Requests\Concerns;

trait ValidatesListQuery
{
    /**
     * Quy tắc validate chung cho tìm kiếm (q) và phân trang (page, per_page).
     *
     * @return array<string, array<int, string>>
     */
    protected function listQueryRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Thông báo lỗi tiếng Việt chung cho tìm kiếm và phân trang.
     *
     * @return array<string, string>
     */
    protected function listQueryMessages(): array
    {
        return [
            'q.string' => 'Từ khóa tìm kiếm phải là chuỗi ký tự.',
            'q.max' => 'Từ khóa tìm kiếm không được vượt quá 255 ký tự.',
            'page.integer' => 'Số trang (page) phải là số nguyên.',
            'page.min' => 'Số trang (page) phải lớn hơn hoặc bằng 1.',
            'per_page.integer' => 'Số bản ghi mỗi trang (per_page) phải là số nguyên.',
            'per_page.min' => 'Số bản ghi mỗi trang (per_page) tối thiểu là 1.',
            'per_page.max' => 'Số bản ghi mỗi trang (per_page) tối đa là 100.',
        ];
    }

    /**
     * Lấy số bản ghi mỗi trang đã được validate.
     */
    public function perPage(int $default = 15): int
    {
        $value = $this->validated('per_page');

        return $value !== null ? (int) $value : $default;
    }

    /**
     * Lấy từ khóa tìm kiếm đã cắt khoảng trắng hai đầu.
     */
    public function searchKeyword(): ?string
    {
        $keyword = trim((string) ($this->validated('q') ?? ''));

        return $keyword !== '' ? $keyword : null;
    }
}
