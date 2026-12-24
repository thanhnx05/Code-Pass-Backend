<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\SubmissionResult;
use App\Models\SystemSetting;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class Judge0Service
{
    /**
     * Ngưỡng bộ nhớ ảo tối thiểu (RLIMIT_AS, đơn vị KB) khi chạy chế độ
     * enable_per_process_and_thread_memory_limit trên WSL2/cgroup v2.
     *
     * @var array<int, int>
     */
    private const PER_PROCESS_MIN_MEMORY_KB = [
        51 => 4096000, // C# (Mono)
        60 => 2048000, // Go
        62 => 4096000, // Java (OpenJDK 13)
        63 => 2048000, // JavaScript (Node.js)
        74 => 2048000, // TypeScript
        78 => 4096000, // Kotlin
        81 => 4096000, // Scala
    ];

    protected string $baseUrl;
    protected ?string $apiKey;

    /** @var array<string, mixed> */
    protected array $settings;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null)
    {
        $this->settings = SystemSetting::getJudge0Settings();
        $resolvedUrl = $baseUrl ?? ($this->settings['judge0_api_url'] ?? config('services.judge0.url', 'http://localhost:2358'));
        $this->baseUrl = rtrim((string) $resolvedUrl, '/');
        $this->apiKey = $apiKey ?? ($this->settings['judge0_api_key'] ?? config('services.judge0.key'));
    }

    /**
     * Khởi tạo HTTP Client cho Judge0.
     */
    protected function client(int $timeoutSeconds = 15): PendingRequest
    {
        $this->refreshDynamicSettings();

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if ($this->apiKey) {
            $headers['X-RapidAPI-Key'] = $this->apiKey;
            $headers['X-Auth-Token'] = $this->apiKey;
        }

        return Http::baseUrl($this->baseUrl)
            ->withHeaders($headers)
            ->timeout($timeoutSeconds);
    }

    /**
     * Đồng bộ lại cấu hình động từ SystemSetting (đã được cache).
     */
    protected function refreshDynamicSettings(): void
    {
        $this->settings = SystemSetting::getJudge0Settings();
        if (!empty($this->settings['judge0_api_url'])) {
            $this->baseUrl = rtrim((string) $this->settings['judge0_api_url'], '/');
        }
        $this->apiKey = $this->settings['judge0_api_key'] ?? config('services.judge0.key');
    }

    /**
     * Lấy danh sách ngôn ngữ lập trình được hỗ trợ.
     */
    public function getLanguages(): array
    {
        $response = $this->client()->get('/languages');

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        Log::error('Judge0 getLanguages failed', ['response' => $response->body()]);
        return [];
    }

    /**
     * Lấy danh sách mã trạng thái chấm bài (Statuses).
     */
    public function getStatuses(): array
    {
        $response = $this->client()->get('/statuses');

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        Log::error('Judge0 getStatuses failed', ['response' => $response->body()]);
        return [];
    }

    /**
     * Lấy thông tin phiên bản Judge0 (/about).
     */
    public function getAbout(): ?array
    {
        return $this->safeGetJson('/about', 5);
    }

    /**
     * Lấy thông số phần cứng của máy chủ Judge0: CPU, RAM, OS (/system_info).
     */
    public function getSystemInfo(): ?array
    {
        return $this->safeGetJson('/system_info', 5);
    }

    /**
     * Lấy trạng thái hàng đợi và worker của Judge0 (/workers).
     */
    public function getWorkers(): ?array
    {
        return $this->safeGetJson('/workers', 5);
    }

    /**
     * Lấy thông số cấu hình hiện tại trên máy chủ Judge0 (/config_info).
     */
    public function getConfigInfo(): ?array
    {
        return $this->safeGetJson('/config_info', 5);
    }

    /**
     * Tổng hợp báo cáo giám sát sức khỏe máy chủ Judge0 (CPU, RAM, Workers, Latency).
     *
     * @return array<string, mixed>
     */
    public function getMonitorReport(): array
    {
        $this->refreshDynamicSettings();

        $startTime = microtime(true);
        $about = $this->getAbout();
        $latencyMs = round((microtime(true) - $startTime) * 1000, 2);

        if ($about === null) {
            return [
                'online' => false,
                'url' => $this->baseUrl,
                'latency_ms' => null,
                'about' => null,
                'system_info' => null,
                'memory_summary' => null,
                'cpu_summary' => null,
                'workers' => [],
            ];
        }

        $systemInfo = $this->getSystemInfo();
        $workers = $this->getWorkers() ?? [];

        return [
            'online' => true,
            'url' => $this->baseUrl,
            'latency_ms' => $latencyMs,
            'about' => $about,
            'system_info' => $systemInfo,
            'memory_summary' => $this->extractMemorySummary($systemInfo),
            'cpu_summary' => $this->extractCpuSummary($systemInfo),
            'workers' => $workers,
        ];
    }

    /**
     * Gửi danh sách test cases theo lô (Batch Submissions) lên Judge0 (tự động chia chunk nếu vượt batch size).
     *
     * @param  array<int, array<string, mixed>>  $submissions
     * @return array<int, array<string, mixed>>
     */
    public function submitBatch(array $submissions): array
    {
        $this->refreshDynamicSettings();
        $batchSize = max(1, (int) ($this->settings['max_submission_batch_size'] ?? 20));
        $chunks = array_chunk($submissions, $batchSize);
        $allTokens = [];

        foreach ($chunks as $chunk) {
            $response = $this->client()->post('/submissions/batch?base64_encoded=true', [
                'submissions' => $chunk,
            ]);

            if (!$response->successful()) {
                Log::error('Judge0 submitBatch failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new Exception('Lỗi khi gửi code lên Judge0: ' . $response->body());
            }

            $allTokens = array_merge($allTokens, $response->json() ?? []);
        }

        return $allTokens;
    }

    /**
     * Lấy kết quả chấm theo lô từ danh sách tokens (hỗ trợ chia chunk).
     *
     * @param  array<int, string>  $tokens
     * @return array{submissions: array<int, array<string, mixed>>}
     */
    public function getBatchResults(array $tokens): array
    {
        if (empty($tokens)) {
            return ['submissions' => []];
        }

        $this->refreshDynamicSettings();
        $batchSize = max(1, (int) ($this->settings['max_submission_batch_size'] ?? 20));
        $fields = 'token,stdout,stderr,compile_output,message,time,memory,status';
        $mergedSubmissions = [];

        foreach (array_chunk($tokens, $batchSize) as $tokenChunk) {
            $response = $this->client()->get('/submissions/batch', [
                'tokens' => implode(',', $tokenChunk),
                'base64_encoded' => 'true',
                'fields' => $fields,
            ]);

            if (!$response->successful()) {
                Log::error('Judge0 getBatchResults failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                continue;
            }

            $data = $response->json();
            $mergedSubmissions = array_merge($mergedSubmissions, $data['submissions'] ?? []);
        }

        return ['submissions' => $mergedSubmissions];
    }

    /**
     * Polling kết quả batch cho đến khi tất cả test cases đã hoàn thành hoặc hết thời gian chờ.
     * Chỉ truy vấn lại các token chưa hoàn tất (status_id = 1 hoặc 2) để giảm tải cho Judge0.
     *
     * @param  array<int, string>  $tokens
     * @return array<string, array<string, mixed>>
     */
    public function pollBatchResults(array $tokens, ?int $maxAttempts = null, ?int $sleepMicroseconds = null): array
    {
        $this->refreshDynamicSettings();
        $attemptsLimit = $maxAttempts ?? max(1, (int) ($this->settings['polling_max_attempts'] ?? 20));
        $intervalUs = $sleepMicroseconds ?? (max(50, (int) ($this->settings['polling_interval_ms'] ?? 300)) * 1000);

        $resultsByToken = [];
        $pendingTokens = array_values(array_unique(array_filter($tokens)));

        for ($attempt = 0; $attempt < $attemptsLimit && !empty($pendingTokens); $attempt++) {
            $batch = $this->getBatchResults($pendingTokens);
            $submissions = $batch['submissions'] ?? [];

            $stillPending = [];
            $seenInBatch = [];

            foreach ($submissions as $item) {
                $token = $item['token'] ?? null;
                if (!$token) {
                    continue;
                }

                $seenInBatch[$token] = true;
                $resultsByToken[$token] = $item;
                $statusId = (int) ($item['status']['id'] ?? 1);

                if ($statusId === 1 || $statusId === 2) {
                    $stillPending[] = $token;
                }
            }

            foreach ($pendingTokens as $tok) {
                if (!isset($seenInBatch[$tok])) {
                    $stillPending[] = $tok;
                }
            }

            $pendingTokens = $stillPending;

            if (empty($pendingTokens)) {
                break;
            }

            if ($attempt + 1 < $attemptsLimit) {
                usleep($intervalUs);
            }
        }

        return $resultsByToken;
    }

    /**
     * Chấm bài tự động toàn diện cho một Submission.
     */
    public function gradeSubmission(Submission $submission): Submission
    {
        $this->refreshDynamicSettings();
        $submission->update(['overall_status' => 'running']);

        /** @var Assignment $assignment */
        $assignment = $submission->assignment;
        $testCases = $assignment->testCases()->orderBy('order')->get();

        if ($testCases->isEmpty()) {
            $submission->update([
                'total_score' => 0,
                'passed_count' => 0,
                'total_count' => 0,
                'overall_status' => 'error',
            ]);
            return $submission->load(['results.testCase', 'assignment']);
        }

        $defaultTimeMs = (int) ($this->settings['default_cpu_time_limit'] ?? 2000);
        $defaultMemoryKb = (int) ($this->settings['default_memory_limit'] ?? 128000);
        $enablePerProcess = (bool) ($this->settings['enable_per_process_limits'] ?? true);

        $cpuLimit = ($assignment->time_limit ?: $defaultTimeMs) / 1000;
        $memoryLimit = $assignment->memory_limit ?: $defaultMemoryKb;
        $languageId = (int) $submission->language_id;

        if ($enablePerProcess && isset(self::PER_PROCESS_MIN_MEMORY_KB[$languageId])) {
            $memoryLimit = max($memoryLimit, self::PER_PROCESS_MIN_MEMORY_KB[$languageId]);
        }

        $batchPayload = [];
        foreach ($testCases as $tc) {
            $batchPayload[] = [
                'language_id' => (int) $submission->language_id,
                'source_code' => base64_encode($submission->source_code),
                'stdin' => base64_encode($tc->input ?? ''),
                'expected_output' => base64_encode($tc->expected_output ?? ''),
                'cpu_time_limit' => $cpuLimit,
                'memory_limit' => $memoryLimit,
                'enable_per_process_and_thread_time_limit' => $enablePerProcess,
                'enable_per_process_and_thread_memory_limit' => $enablePerProcess,
            ];
        }

        try {
            $responseTokens = $this->submitBatch($batchPayload);
        } catch (Exception $e) {
            Log::error('Lỗi nộp bài lên Judge0:', ['submission_id' => $submission->id, 'error' => $e->getMessage()]);
            $submission->update(['overall_status' => 'error']);
            throw $e;
        }

        $tokens = [];
        $testCaseTokenMap = [];

        foreach ($testCases as $index => $tc) {
            $token = $responseTokens[$index]['token'] ?? null;
            if ($token) {
                $tokens[] = $token;
                $testCaseTokenMap[$tc->id] = $token;

                SubmissionResult::updateOrCreate(
                    [
                        'submission_id' => $submission->id,
                        'test_case_id' => $tc->id,
                    ],
                    [
                        'judge0_token' => $token,
                        'status_id' => 1,
                        'status_description' => 'In Queue',
                        'score' => 0,
                        'passed' => false,
                    ]
                );
            }
        }

        $resultsByToken = $this->pollBatchResults($tokens);

        $passedCount = 0;
        $earnedScore = 0;
        $hasCompileError = false;
        $hasRuntimeError = false;
        $hasUnfinishedTimeout = false;

        foreach ($testCases as $tc) {
            $token = $testCaseTokenMap[$tc->id] ?? null;
            $res = $token ? ($resultsByToken[$token] ?? null) : null;

            $statusId = (int) ($res['status']['id'] ?? 13);
            $statusDesc = $res['status']['description'] ?? 'Internal Error';
            $stdout = $this->decodeBase64($res['stdout'] ?? null);
            $stderr = $this->decodeBase64($res['stderr'] ?? null);
            $compileOutput = $this->decodeBase64($res['compile_output'] ?? null);
            $message = $this->decodeBase64($res['message'] ?? null);
            $time = isset($res['time']) ? (float) $res['time'] : null;
            $memory = isset($res['memory']) ? (int) $res['memory'] : null;

            if ($statusId === 1 || $statusId === 2) {
                $hasUnfinishedTimeout = true;
                $message = $message ?? 'Quá thời gian chờ kết quả chấm từ Judge0.';
            } elseif ($statusId === 6) {
                $hasCompileError = true;
            } elseif (in_array($statusId, [7, 8, 9, 10, 11, 12, 13, 14], true)) {
                $hasRuntimeError = true;
            }

            $passed = ($statusId === 3);
            $tcScore = $passed ? (int) $tc->score : 0;

            if ($passed) {
                $passedCount++;
                $earnedScore += $tcScore;
            }

            SubmissionResult::updateOrCreate(
                [
                    'submission_id' => $submission->id,
                    'test_case_id' => $tc->id,
                ],
                [
                    'judge0_token' => $token ?? '',
                    'stdout' => $stdout,
                    'stderr' => $stderr,
                    'compile_output' => $compileOutput,
                    'message' => $message,
                    'time' => $time,
                    'memory' => $memory,
                    'status_id' => $statusId,
                    'status_description' => $statusDesc,
                    'score' => $tcScore,
                    'passed' => $passed,
                ]
            );
        }

        $totalTestCases = $testCases->count();
        if ($assignment->max_score && $earnedScore > $assignment->max_score) {
            $earnedScore = $assignment->max_score;
        }

        if ($passedCount === $totalTestCases && $totalTestCases > 0) {
            $overallStatus = 'accepted';
        } elseif ($hasCompileError || $hasUnfinishedTimeout) {
            $overallStatus = 'error';
        } elseif ($passedCount > 0) {
            $overallStatus = 'partial';
        } elseif ($hasRuntimeError) {
            $overallStatus = 'error';
        } else {
            $overallStatus = 'wrong_answer';
        }

        $submission->update([
            'total_score' => $earnedScore,
            'passed_count' => $passedCount,
            'total_count' => $totalTestCases,
            'overall_status' => $overallStatus,
        ]);

        return $submission->fresh(['results.testCase', 'assignment']);
    }

    /**
     * Gọi GET JSON an toàn cho các API giám sát (không ném lỗi khi Judge0 offline).
     */
    protected function safeGetJson(string $endpoint, int $timeoutSeconds = 5): ?array
    {
        try {
            $response = $this->client($timeoutSeconds)->get($endpoint);
            if ($response->successful()) {
                $json = $response->json();
                return is_array($json) ? $json : null;
            }
        } catch (Throwable $e) {
            Log::warning("Judge0 safeGetJson({$endpoint}) unreachable: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Trích xuất thông số RAM dễ đọc từ dữ liệu /system_info của Judge0.
     *
     * @param  array<string, mixed>|null  $systemInfo
     * @return array<string, mixed>|null
     */
    protected function extractMemorySummary(?array $systemInfo): ?array
    {
        if (!$systemInfo) {
            return null;
        }

        $totalRaw = $systemInfo['MemTotal'] ?? $systemInfo['Memory'] ?? null;
        $availRaw = $systemInfo['MemAvailable'] ?? $systemInfo['MemFree'] ?? null;

        if ($totalRaw === null && $availRaw === null) {
            return null;
        }

        $totalKb = $this->parseSizeToKb((string) $totalRaw);
        $availKb = $this->parseSizeToKb((string) $availRaw);
        $usedKb = ($totalKb !== null && $availKb !== null) ? max(0, $totalKb - $availKb) : null;

        return [
            'raw_total' => $totalRaw,
            'raw_available' => $availRaw,
            'total_mb' => $totalKb !== null ? round($totalKb / 1024, 2) : null,
            'available_mb' => $availKb !== null ? round($availKb / 1024, 2) : null,
            'used_mb' => $usedKb !== null ? round($usedKb / 1024, 2) : null,
            'usage_percent' => ($totalKb && $usedKb !== null) ? round(($usedKb / $totalKb) * 100, 2) : null,
        ];
    }

    /**
     * Trích xuất thông tin CPU từ dữ liệu /system_info của Judge0.
     *
     * @param  array<string, mixed>|null  $systemInfo
     * @return array<string, mixed>|null
     */
    protected function extractCpuSummary(?array $systemInfo): ?array
    {
        if (!$systemInfo) {
            return null;
        }

        $model = $systemInfo['Model name'] ?? $systemInfo['CPU'] ?? null;
        $cores = $systemInfo['CPU(s)'] ?? $systemInfo['Cores'] ?? null;
        $arch = $systemInfo['Architecture'] ?? null;

        if ($model === null && $cores === null && $arch === null) {
            return null;
        }

        return [
            'model' => $model,
            'cores' => is_numeric($cores) ? (int) $cores : $cores,
            'architecture' => $arch,
        ];
    }

    private function parseSizeToKb(string $raw): ?int
    {
        if (!preg_match('/([0-9]+(?:\.[0-9]+)?)\s*(kB|KB|MB|GB|B)?/i', $raw, $m)) {
            return null;
        }

        $num = (float) $m[1];
        $unit = strtoupper($m[2] ?? 'KB');

        return match ($unit) {
            'GB' => (int) round($num * 1024 * 1024),
            'MB' => (int) round($num * 1024),
            'B' => (int) round($num / 1024),
            default => (int) round($num),
        };
    }

    /**
     * Giải mã an toàn chuỗi base64 và đảm bảo định dạng UTF-8.
     */
    protected function decodeBase64(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $decoded = base64_decode(trim($value), true);
        if ($decoded === false) {
            return $value;
        }

        return mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
    }
}
