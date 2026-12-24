<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Role;
use App\Models\Submission;
use App\Models\SystemSetting;
use App\Models\TestCase as AssignmentTestCase;
use App\Models\User;
use App\Services\Judge0Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LeaderboardAndAdminSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $lecturer;
    private User $otherLecturer;
    private User $stu1;
    private User $stu2;
    private User $stu3;
    private User $stuUnenrolled;

    private Course $course;
    private Assignment $asg1;
    private Assignment $asg2;
    private Assignment $asgDraft;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Admin']);
        $lecRole = Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Lecturer']);
        $stuRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Student']);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@sys.vn',
            'password' => bcrypt('123456'),
            'role_id' => $adminRole->id,
        ]);

        $this->lecturer = User::create([
            'name' => 'Lecturer Owner',
            'email' => 'lec@sys.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecRole->id,
        ]);

        $this->otherLecturer = User::create([
            'name' => 'Other Lecturer',
            'email' => 'otherlec@sys.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecRole->id,
        ]);

        $this->stu1 = User::create([
            'name' => 'Trần Minh Quân',
            'email' => 'quan@sys.vn',
            'student_id' => 'SV001',
            'password' => bcrypt('123456'),
            'role_id' => $stuRole->id,
        ]);

        $this->stu2 = User::create([
            'name' => 'Lê Bảo Ngọc',
            'email' => 'ngoc@sys.vn',
            'student_id' => 'SV002',
            'password' => bcrypt('123456'),
            'role_id' => $stuRole->id,
        ]);

        $this->stu3 = User::create([
            'name' => 'Phạm Gia Huy',
            'email' => 'huy@sys.vn',
            'student_id' => 'SV003',
            'password' => bcrypt('123456'),
            'role_id' => $stuRole->id,
        ]);

        $this->stuUnenrolled = User::create([
            'name' => 'Người Ngoài Lớp',
            'email' => 'out@sys.vn',
            'student_id' => 'SV999',
            'password' => bcrypt('123456'),
            'role_id' => $stuRole->id,
        ]);

        $this->course = Course::create([
            'user_id' => $this->lecturer->id,
            'name' => 'Cấu trúc dữ liệu & Giải thuật',
            'code' => 'DSA2026',
            'semester' => 'HK1-2026',
        ]);

        $this->course->students()->attach([
            $this->stu1->id => ['enrolled_at' => now()],
            $this->stu2->id => ['enrolled_at' => now()],
            $this->stu3->id => ['enrolled_at' => now()],
        ]);

        $this->asg1 = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Bài 1: Mảng một chiều',
            'description' => 'Mô tả 1',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDays(3),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->asg2 = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Bài 2: Tìm kiếm nhị phân',
            'description' => 'Mô tả 2',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 150,
            'start_time' => now()->subDays(2),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->asgDraft = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Bài 3: Nháp',
            'description' => 'Mô tả nháp',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 200,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'draft',
        ]);
    }

    public function test_course_and_assignment_leaderboard_with_search_and_rank_filters(): void
    {
        // stu1: nộp 2 lần ở bài 1 (40 rồi 100) + bài 2 đạt 120 => tổng best = 220 (Hạng 1)
        Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 40,
            'passed_count' => 2,
            'total_count' => 5,
            'overall_status' => 'partial',
            'submitted_at' => now()->subHours(5),
        ]);
        Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 5,
            'total_count' => 5,
            'overall_status' => 'accepted',
            'submitted_at' => now()->subHours(4),
        ]);
        Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $this->asg2->id,
            'source_code' => 'print(2)',
            'language_id' => 71,
            'total_score' => 120,
            'passed_count' => 4,
            'total_count' => 5,
            'overall_status' => 'partial',
            'submitted_at' => now()->subHours(3),
        ]);

        // stu2: bài 1 đạt 90 => tổng best = 90 (Hạng 2)
        Submission::create([
            'user_id' => $this->stu2->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 90,
            'passed_count' => 4,
            'total_count' => 5,
            'overall_status' => 'partial',
            'submitted_at' => now()->subHours(2),
        ]);

        // Giảng viên nộp thử bài 1 đạt 100 -> KHÔNG được làm nhiễu bảng xếp hạng sinh viên
        Submission::create([
            'user_id' => $this->lecturer->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 5,
            'total_count' => 5,
            'overall_status' => 'accepted',
            'submitted_at' => now()->subHours(6),
        ]);

        // stu3 chưa nộp bài nào -> vẫn có mặt ở bảng xếp hạng lớp với 0 điểm (Hạng 3)

        // Sinh viên ngoài lớp & giảng viên khác bị chặn 403
        $this->actingAs($this->stuUnenrolled, 'sanctum')
            ->getJson("/api/courses/{$this->course->id}/leaderboard")
            ->assertStatus(403);
        $this->actingAs($this->otherLecturer, 'sanctum')
            ->getJson("/api/courses/{$this->course->id}/leaderboard")
            ->assertStatus(403);

        // 1. Xem toàn bộ bảng xếp hạng lớp (max_total_score = 100 + 150 = 250, không tính bài draft)
        $courseLb = $this->actingAs($this->stu1, 'sanctum')
            ->getJson("/api/courses/{$this->course->id}/leaderboard")
            ->assertStatus(200);

        $courseLb->assertJsonPath('success', true)
            ->assertJsonPath('statusCode', 200)
            ->assertJsonPath('data.course.max_total_score', 250)
            ->assertJsonPath('data.course.assignments_count', 2)
            ->assertJsonCount(3, 'data.leaderboard')
            ->assertJsonPath('data.leaderboard.0.rank', 1)
            ->assertJsonPath('data.leaderboard.0.user_id', $this->stu1->id)
            ->assertJsonPath('data.leaderboard.0.total_score', 220)
            ->assertJsonPath('data.leaderboard.1.rank', 2)
            ->assertJsonPath('data.leaderboard.1.user_id', $this->stu2->id)
            ->assertJsonPath('data.leaderboard.1.total_score', 90)
            ->assertJsonPath('data.leaderboard.2.rank', 3)
            ->assertJsonPath('data.leaderboard.2.user_id', $this->stu3->id)
            ->assertJsonPath('data.leaderboard.2.total_score', 0);

        // 2. Tìm kiếm theo MSSV (?q=SV002) -> vẫn giữ nguyên thứ hạng thực là Hạng 2
        $searchRes = $this->actingAs($this->stu1, 'sanctum')
            ->getJson("/api/courses/{$this->course->id}/leaderboard?q=SV002")
            ->assertStatus(200);

        $searchRes->assertJsonCount(1, 'data.leaderboard')
            ->assertJsonPath('data.leaderboard.0.rank', 2)
            ->assertJsonPath('data.leaderboard.0.user.student_id', 'SV002');

        // 3. Lọc trên bảng xếp hạng bài tập (?q=Ngọc & ?min_score=95)
        $asgSearch = $this->actingAs($this->lecturer, 'sanctum')
            ->getJson("/api/assignments/{$this->asg1->id}/leaderboard?q=Ngọc")
            ->assertStatus(200);
        $asgSearch->assertJsonCount(1, 'data.leaderboard')
            ->assertJsonPath('data.leaderboard.0.rank', 2)
            ->assertJsonPath('data.leaderboard.0.max_score', 90);

        $asgMinScore = $this->actingAs($this->lecturer, 'sanctum')
            ->getJson("/api/assignments/{$this->asg1->id}/leaderboard?min_score=95")
            ->assertStatus(200);
        $asgMinScore->assertJsonCount(1, 'data.leaderboard')
            ->assertJsonPath('data.leaderboard.0.user_id', $this->stu1->id);
    }

    public function test_admin_daily_activity_chart_report(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 1,
            'total_count' => 1,
            'overall_status' => 'accepted',
            'submitted_at' => now(),
        ]);

        Submission::create([
            'user_id' => $this->stu2->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(0)',
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 1,
            'overall_status' => 'wrong_answer',
            'submitted_at' => now()->subDay(),
        ]);

        // Giảng viên không được truy cập báo cáo quản trị
        $this->actingAs($this->lecturer, 'sanctum')
            ->getJson('/api/admin/stats/daily?days=7')
            ->assertStatus(403);

        $report = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/stats/daily?days=7')
            ->assertStatus(200);

        $report->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.days', 7)
            ->assertJsonPath('data.summary.total_submissions', 2)
            ->assertJsonPath('data.summary.total_accepted_submissions', 1)
            ->assertJsonCount(7, 'data.chart_data');

        $byDate = collect($report->json('data.chart_data'))->keyBy('date');
        $this->assertEquals(1, $byDate[$today]['submissions_count']);
        $this->assertEquals(1, $byDate[$today]['accepted_submissions_count']);
        $this->assertEquals(1, $byDate[$yesterday]['submissions_count']);
        $this->assertEquals(0, $byDate[$yesterday]['accepted_submissions_count']);
    }

    public function test_admin_can_monitor_judge0_online_and_offline(): void
    {
        Http::fake([
            '*/about' => Http::response(['version' => '1.13.1'], 200),
            '*/system_info' => Http::response([
                'Architecture' => 'x86_64',
                'CPU(s)' => '8',
                'Model name' => 'Intel(R) Core(TM) i7',
                'MemTotal' => '16384000 kB',
                'MemAvailable' => '8192000 kB',
            ], 200),
            '*/workers' => Http::response([
                ['queue' => '1.13.1', 'size' => 0, 'available' => 4, 'idle' => 4, 'working' => 0],
            ], 200),
        ]);

        $this->actingAs($this->lecturer, 'sanctum')
            ->getJson('/api/admin/judge0/monitor')
            ->assertStatus(403);

        $res = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/judge0/monitor')
            ->assertStatus(200);

        $res->assertJsonPath('data.online', true)
            ->assertJsonPath('data.about.version', '1.13.1')
            ->assertJsonPath('data.cpu_summary.cores', 8)
            ->assertJsonPath('data.memory_summary.usage_percent', 50)
            ->assertJsonPath('data.workers.0.available', 4)
            ->assertJsonStructure(['data' => ['laravel_queue' => ['pending_jobs', 'failed_jobs']]]);
    }

    public function test_admin_can_configure_judge0_parameters_and_service_uses_batch_chunking(): void
    {
        $postBatchSizes = [];

        Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$postBatchSizes) {
            $url = $request->url();

            if (str_contains($url, '/config_info')) {
                return Http::response(['max_submission_batch_size' => 20], 200);
            }

            if ($request->method() === 'POST' && str_contains($url, 'http://custom-judge0:2358/submissions/batch')) {
                $items = $request->data()['submissions'] ?? [];
                $postBatchSizes[] = count($items);
                $offset = array_sum($postBatchSizes) - count($items);
                $tokens = [];
                foreach ($items as $idx => $_) {
                    $num = $offset + $idx + 1;
                    $tokens[] = ['token' => "tok-{$num}"];
                }
                return Http::response($tokens, 201);
            }

            if ($request->method() === 'GET' && str_contains($url, 'http://custom-judge0:2358/submissions/batch')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $tokens = explode(',', (string) ($query['tokens'] ?? ''));
                $subs = [];
                foreach ($tokens as $tok) {
                    $num = str_replace('tok-', '', $tok);
                    $subs[] = [
                        'token' => $tok,
                        'stdout' => base64_encode("{$num}\n"),
                        'time' => '0.01',
                        'memory' => 4000,
                        'status' => ['id' => 3, 'description' => 'Accepted'],
                    ];
                }
                return Http::response(['submissions' => $subs], 200);
            }

            return Http::response([], 404);
        });

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/judge0/config')
            ->assertStatus(200)
            ->assertJsonPath('data.settings.default_cpu_time_limit', 2000);

        // Validate giá trị sai phạm vi -> 422
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/admin/judge0/config', ['default_cpu_time_limit' => 50])
            ->assertStatus(422);

        // Cập nhật URL mới và max_submission_batch_size = 2
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/admin/judge0/config', [
                'judge0_api_url' => 'http://custom-judge0:2358',
                'default_cpu_time_limit' => 3000,
                'default_memory_limit' => 256000,
                'max_submission_batch_size' => 2,
                'polling_max_attempts' => 5,
                'polling_interval_ms' => 100,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.settings.judge0_api_url', 'http://custom-judge0:2358')
            ->assertJsonPath('data.settings.max_submission_batch_size', 2);

        // Tạo 3 test cases -> với batch_size = 2, Judge0Service sẽ tự tách thành 2 lô (2 + 1) gửi sang custom-judge0
        for ($i = 1; $i <= 3; $i++) {
            AssignmentTestCase::create([
                'assignment_id' => $this->asg1->id,
                'input' => "{$i}\n",
                'expected_output' => "{$i}\n",
                'score' => 10,
                'is_sample' => true,
                'order' => $i,
            ]);
        }

        $submission = Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $this->asg1->id,
            'source_code' => 'print(input())',
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 3,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $graded = app(Judge0Service::class)->gradeSubmission($submission);

        $this->assertEquals([2, 1], $postBatchSizes);
        $this->assertEquals('accepted', $graded->overall_status);
        $this->assertEquals(30, $graded->total_score);
        $this->assertEquals(3, $graded->passed_count);
    }

    public function test_docker_judge0_url_is_not_overridden_by_loopback_db_setting(): void
    {
        Cache::forget(SystemSetting::CACHE_KEY_JUDGE0);
        config(['services.judge0.url' => 'http://judge0-server:2358']);

        SystemSetting::updateJudge0Settings([
            'judge0_api_url' => 'http://localhost:2358',
        ]);

        $this->assertSame(
            'http://judge0-server:2358',
            SystemSetting::getJudge0Settings()['judge0_api_url']
        );

        SystemSetting::updateJudge0Settings([
            'judge0_api_url' => 'http://custom-judge0:2358',
        ]);

        $this->assertSame(
            'http://custom-judge0:2358',
            SystemSetting::getJudge0Settings()['judge0_api_url']
        );
    }

    public function test_java_submission_applies_per_process_min_memory_limit(): void
    {
        Cache::forget(SystemSetting::CACHE_KEY_JUDGE0);
        SystemSetting::updateJudge0Settings([
            'judge0_api_url' => 'http://custom-judge0:2358',
            'enable_per_process_limits' => true,
            'polling_max_attempts' => 2,
            'polling_interval_ms' => 50,
        ]);

        $capturedMemoryLimits = [];

        Http::fake(function ($request) use (&$capturedMemoryLimits) {
            $url = $request->url();

            if ($request->method() === 'POST' && str_contains($url, 'http://custom-judge0:2358/submissions/batch')) {
                $payload = $request->data()['submissions'] ?? [];
                foreach ($payload as $item) {
                    $capturedMemoryLimits[] = $item['memory_limit'] ?? null;
                }

                return Http::response([['token' => 'tok-java-1']], 201);
            }

            if ($request->method() === 'GET' && str_contains($url, 'http://custom-judge0:2358/submissions/batch')) {
                return Http::response([
                    'submissions' => [
                        [
                            'token' => 'tok-java-1',
                            'stdout' => base64_encode("1 2 3 4\n"),
                            'time' => '0.12',
                            'memory' => 25000,
                            'status' => ['id' => 3, 'description' => 'Accepted'],
                        ],
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        $javaAsg = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Java Sort Test',
            'description' => 'Sort array',
            'language_id' => 62,
            'language_name' => 'Java (OpenJDK 13.0.1)',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'max_submissions' => 10,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        AssignmentTestCase::create([
            'assignment_id' => $javaAsg->id,
            'input' => "4\n3 1 4 2\n",
            'expected_output' => "1 2 3 4\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        $submission = Submission::create([
            'user_id' => $this->stu1->id,
            'assignment_id' => $javaAsg->id,
            'source_code' => 'public class Main { public static void main(String[] a) {} }',
            'language_id' => 62,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 1,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $graded = app(Judge0Service::class)->gradeSubmission($submission);

        $this->assertSame([4096000], $capturedMemoryLimits);
        $this->assertSame('accepted', $graded->overall_status);
        $this->assertSame(100, $graded->total_score);
    }
}
