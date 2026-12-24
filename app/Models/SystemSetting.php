<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SystemSetting extends Model
{
    public const CACHE_KEY_JUDGE0 = 'system_settings.judge0';

    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
    ];

    /**
     * Cấu hình mặc định cho Judge0 Sandbox.
     *
     * @return array<string, array{default: mixed, type: string, description: string}>
     */
    public static function judge0Definitions(): array
    {
        return [
            'judge0_api_url' => [
                'default' => config('services.judge0.url', 'http://localhost:2358'),
                'type' => 'string',
                'description' => 'Địa chỉ URL của Judge0 Server',
            ],
            'judge0_api_key' => [
                'default' => config('services.judge0.key'),
                'type' => 'string',
                'description' => 'API Key xác thực với Judge0 (nếu có)',
            ],
            'default_cpu_time_limit' => [
                'default' => 2000,
                'type' => 'integer',
                'description' => 'Giới hạn thời gian CPU mặc định (ms)',
            ],
            'default_memory_limit' => [
                'default' => 128000,
                'type' => 'integer',
                'description' => 'Giới hạn bộ nhớ RAM mặc định (KB)',
            ],
            'max_submission_batch_size' => [
                'default' => 20,
                'type' => 'integer',
                'description' => 'Số test case tối đa gửi trong một lô (batch) tới Judge0',
            ],
            'polling_max_attempts' => [
                'default' => 20,
                'type' => 'integer',
                'description' => 'Số lần thử lấy kết quả tối đa khi polling Judge0',
            ],
            'polling_interval_ms' => [
                'default' => 300,
                'type' => 'integer',
                'description' => 'Khoảng thời gian chờ giữa hai lần polling (ms)',
            ],
            'enable_per_process_limits' => [
                'default' => true,
                'type' => 'boolean',
                'description' => 'Bật giới hạn theo tiến trình/luồng (tương thích WSL2/cgroup v2)',
            ],
        ];
    }

    /**
     * Lấy bộ thông số cấu hình Judge0 hiện hành (kết hợp mặc định và DB, có cache).
     *
     * @return array<string, mixed>
     */
    public static function getJudge0Settings(): array
    {
        $definitions = self::judge0Definitions();
        $defaults = [];
        foreach ($definitions as $key => $meta) {
            $defaults[$key] = $meta['default'];
        }

        try {
            $resolved = Cache::remember(self::CACHE_KEY_JUDGE0, 3600, function () use ($definitions, $defaults): array {
                $rows = self::whereIn('key', array_keys($definitions))->get()->keyBy('key');
                $resolved = $defaults;

                foreach ($definitions as $key => $meta) {
                    if ($rows->has($key)) {
                        $resolved[$key] = self::castValue($rows[$key]->value, $meta['type']);
                    }
                }

                return $resolved;
            });
        } catch (Throwable) {
            $resolved = $defaults;
        }

        $resolved['judge0_api_url'] = self::resolveJudge0ApiUrl(
            isset($resolved['judge0_api_url']) ? (string) $resolved['judge0_api_url'] : null,
            (string) config('services.judge0.url', 'http://localhost:2358')
        );

        return $resolved;
    }

    /**
     * Tránh để URL loopback (localhost/127.0.0.1/::1) lưu trong DB dùng chung
     * ghi đè lên URL mạng nội bộ Docker (vd: http://judge0-server:2358).
     */
    private static function resolveJudge0ApiUrl(?string $configuredUrl, string $envDefaultUrl): string
    {
        $configured = trim((string) ($configuredUrl ?? ''));
        $envDefault = trim($envDefaultUrl);

        if ($configured === '') {
            return $envDefault;
        }

        $loopbackHosts = ['localhost', '127.0.0.1', '::1'];
        $configuredHost = strtolower((string) parse_url($configured, PHP_URL_HOST));
        $envDefaultHost = strtolower((string) parse_url($envDefault, PHP_URL_HOST));

        if (
            in_array($configuredHost, $loopbackHosts, true)
            && $envDefaultHost !== ''
            && !in_array($envDefaultHost, $loopbackHosts, true)
        ) {
            return $envDefault;
        }

        return $configured;
    }

    /**
     * Cập nhật các thông số Judge0 vào DB và xóa cache.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function updateJudge0Settings(array $values): array
    {
        $definitions = self::judge0Definitions();

        foreach ($values as $key => $val) {
            if (!isset($definitions[$key])) {
                continue;
            }

            $meta = $definitions[$key];
            $storedValue = $val === null
                ? null
                : ($meta['type'] === 'boolean' ? ($val ? '1' : '0') : (string) $val);

            self::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $storedValue,
                    'type' => $meta['type'],
                    'description' => $meta['description'],
                ]
            );
        }

        Cache::forget(self::CACHE_KEY_JUDGE0);
        Cache::forget('judge0.languages');
        Cache::forget('judge0.statuses');

        return self::getJudge0Settings();
    }

    private static function castValue(?string $raw, string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $raw,
            'float' => (float) $raw,
            'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            default => $raw,
        };
    }
}
