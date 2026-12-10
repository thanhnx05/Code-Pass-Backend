<?php

namespace Tests\Feature;

use App\Jobs\GradeSubmissionJob;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Role;
use App\Models\Submission;
use App\Models\SubmissionResult;
use App\Models\SystemSetting;
use App\Models\TestCase;
use App\Models\User;
use App\Services\Judge0Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase as BaseTestCase;

class ApiSecurityAndAuthorizationTest extends BaseTestCase
{
    use RefreshDatabase;

    private Role $adminRole;
    private Role $lecturerRole;
    private Role $studentRole;

    private User $admin;
    private User $lecturerA;
    private User $lecturerB;
    private User $studentEnrolled;
    private User $studentOther;

    private Course $courseA;
    private Course $courseB;
    private Assignment $assignmentA;
    private Assignment $assignmentADraft;
    private Assignment $assignmentB;
    private TestCase $sampleTcA;
    private TestCase $hiddenTcA;
    private TestCase $tcB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Admin']);
        $this->lecturerRole = Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Lecturer']);
        $this->studentRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Student']);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.vn',
            'password' => bcrypt('123456'),
            'role_id' => $this->adminRole->id,
        ]);

        $this->lecturerA = User::create([
            'name' => 'Lecturer A',
            'email' => 'leca@test.vn',
            'password' => bcrypt('123456'),
            'role_id' => $this->lecturerRole->id,
        ]);

        $this->lecturerB = User::create([
            'name' => 'Lecturer B',
            'email' => 'lecb@test.vn',
            'password' => bcrypt('123456'),
            'role_id' => $this->lecturerRole->id,
        ]);

        $this->studentEnrolled = User::create([
            'name' => 'Student 1',
            'email' => 'stu1@test.vn',
            'student_id' => 'SV001',
            'password' => bcrypt('123456'),
            'role_id' => $this->studentRole->id,
        ]);

        $this->studentOther = User::create([
            'name' => 'Student 2',
            'email' => 'stu2@test.vn',
            'student_id' => 'SV002',
            'password' => bcrypt('123456'),
            'role_id' => $this->studentRole->id,
        ]);

        $this->courseA = Course::create([
            'user_id' => $this->lecturerA->id,
            'name' => 'Course A',
            'code' => 'CRSA',
            'semester' => 'HK1-2026',
        ]);
        $this->courseA->students()->attach($this->studentEnrolled->id, ['enrolled_at' => now()]);

        $this->courseB = Course::create([
            'user_id' => $this->lecturerB->id,
            'name' => 'Course B',
            'code' => 'CRSB',
            'semester' => 'HK1-2026',
        ]);

        $this->assignmentA = Assignment::create([
            'course_id' => $this->courseA->id,
            'title' => 'Assignment A Published',
            'description' => 'Desc A',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->assignmentADraft = Assignment::create([
            'course_id' => $this->courseA->id,
            'title' => 'Assignment A Draft',
            'description' => 'Desc Draft',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'draft',
        ]);

        $this->assignmentB = Assignment::create([
            'course_id' => $this->courseB->id,
            'title' => 'Assignment B Published',
            'description' => 'Desc B',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->sampleTcA = TestCase::create([
            'assignment_id' => $this->assignmentA->id,
            'input' => "1\n",
            'expected_output' => "1\n",
            'score' => 50,
            'is_sample' => true,
            'order' => 1,
        ]);

        $this->hiddenTcA = TestCase::create([
            'assignment_id' => $this->assignmentA->id,
            'input' => "SECRET_INPUT\n",
            'expected_output' => "SECRET_OUTPUT\n",
            'score' => 50,
            'is_sample' => false,
            'order' => 2,
        ]);

        $this->tcB = TestCase::create([
            'assignment_id' => $this->assignmentB->id,
            'input' => "2\n",
            'expected_output' => "2\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);
    }

    public function test_course_policies_and_visibility_scoping(): void
    {
        // Giảng viên B không thể xem/sửa/xóa/tạo mã mời trên khóa học của Giảng viên A
        $this->actingAs($this->lecturerB, 'sanctum')->getJson("/api/courses/{$this->courseA->id}")->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->putJson("/api/courses/{$this->courseA->id}", ['name' => 'Hack'])->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->postJson("/api/courses/{$this->courseA->id}/invitations")->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->deleteJson("/api/courses/{$this->courseA->id}")->assertStatus(403);

        // Sinh viên chưa ghi danh không xem được khóa học A
        $this->actingAs($this->studentOther, 'sanctum')->getJson("/api/courses/{$this->courseA->id}")->assertStatus(403);

        // Sinh viên đã ghi danh xem được khóa học A nhưng không thấy bài tập draft
        $res = $this->actingAs($this->studentEnrolled, 'sanctum')->getJson("/api/courses/{$this->courseA->id}");
        $res->assertStatus(200);
        $assignmentIds = collect($res->json('data.assignments'))->pluck('id')->all();
        $this->assertContains($this->assignmentA->id, $assignmentIds);
        $this->assertNotContains($this->assignmentADraft->id, $assignmentIds);

        // Admin sửa được khóa học của bất kỳ giảng viên nào
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/courses/{$this->courseA->id}", ['name' => 'Course A Updated'])
            ->assertStatus(200);
    }

    public function test_assignment_policies_and_scoping(): void
    {
        // Danh sách bài tập của sinh viên chỉ gồm bài published thuộc khóa học đã tham gia
        $stuList = $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/assignments')->assertStatus(200);
        $stuIds = collect($stuList->json('data'))->pluck('id')->all();
        $this->assertEquals([$this->assignmentA->id], $stuIds);

        // Danh sách bài tập của Giảng viên A chỉ gồm bài của Course A
        $lecList = $this->actingAs($this->lecturerA, 'sanctum')->getJson('/api/assignments')->assertStatus(200);
        $lecIds = collect($lecList->json('data'))->pluck('id')->all();
        $this->assertContains($this->assignmentA->id, $lecIds);
        $this->assertContains($this->assignmentADraft->id, $lecIds);
        $this->assertNotContains($this->assignmentB->id, $lecIds);

        // Sinh viên không xem được bài nháp hoặc bài khóa khác
        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson("/api/assignments/{$this->assignmentADraft->id}")->assertStatus(403);
        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson("/api/assignments/{$this->assignmentB->id}")->assertStatus(403);
        $this->actingAs($this->studentOther, 'sanctum')->getJson("/api/assignments/{$this->assignmentA->id}")->assertStatus(403);

        // Giảng viên B không được tạo/sửa/xóa bài tập trên khóa của Giảng viên A
        $this->actingAs($this->lecturerB, 'sanctum')->postJson('/api/assignments', [
            'course_id' => $this->courseA->id,
            'title' => 'Unauthorized',
            'description' => 'Desc',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'start_time' => now()->toDateTimeString(),
            'end_time' => now()->addDay()->toDateTimeString(),
        ])->assertStatus(403);

        $this->actingAs($this->lecturerB, 'sanctum')->putJson("/api/assignments/{$this->assignmentA->id}", ['title' => 'Hack'])->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->deleteJson("/api/assignments/{$this->assignmentA->id}")->assertStatus(403);
    }

    public function test_test_case_policies_and_hidden_test_cases_never_leak(): void
    {
        // Giảng viên B không thể truy cập/chỉnh sửa test cases của bài tập thuộc Giảng viên A
        $this->actingAs($this->lecturerB, 'sanctum')->getJson("/api/assignments/{$this->assignmentA->id}/test-cases")->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->getJson("/api/test-cases/{$this->hiddenTcA->id}")->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->putJson("/api/test-cases/{$this->hiddenTcA->id}", ['score' => 99])->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->deleteJson("/api/test-cases/{$this->hiddenTcA->id}")->assertStatus(403);

        // Giảng viên A quản lý được test case của mình
        $this->actingAs($this->lecturerA, 'sanctum')->getJson("/api/test-cases/{$this->hiddenTcA->id}")->assertStatus(200);

        // Sinh viên xem chi tiết bài tập chỉ thấy sample test case
        $asgRes = $this->actingAs($this->studentEnrolled, 'sanctum')
            ->getJson("/api/assignments/{$this->assignmentA->id}")
            ->assertStatus(200);
        $returnedTcs = $asgRes->json('data.test_cases');
        $this->assertCount(1, $returnedTcs);
        $this->assertEquals($this->sampleTcA->id, $returnedTcs[0]['id']);

        // Tạo submission có kết quả cho cả sample & hidden test case
        $submission = Submission::create([
            'user_id' => $this->studentEnrolled->id,
            'assignment_id' => $this->assignmentA->id,
            'source_code' => 'print(input())',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 2,
            'total_count' => 2,
            'overall_status' => 'accepted',
            'submitted_at' => now(),
        ]);

        SubmissionResult::create([
            'submission_id' => $submission->id,
            'test_case_id' => $this->sampleTcA->id,
            'judge0_token' => 'tok-sample',
            'stdout' => "1\n",
            'status_id' => 3,
            'status_description' => 'Accepted',
            'score' => 50,
            'passed' => true,
        ]);

        SubmissionResult::create([
            'submission_id' => $submission->id,
            'test_case_id' => $this->hiddenTcA->id,
            'judge0_token' => 'tok-hidden',
            'stdout' => "SECRET_OUTPUT\n",
            'status_id' => 3,
            'status_description' => 'Accepted',
            'score' => 50,
            'passed' => true,
        ]);

        // Sinh viên xem bài nộp KHÔNG ĐƯỢC thấy input/expected_output của hidden test case
        $subRes = $this->actingAs($this->studentEnrolled, 'sanctum')
            ->getJson("/api/submissions/{$submission->id}")
            ->assertStatus(200);

        $results = collect($subRes->json('data.results'))->keyBy('test_case_id');
        $this->assertArrayHasKey('input', $results[$this->sampleTcA->id]['test_case']);
        $this->assertArrayHasKey('expected_output', $results[$this->sampleTcA->id]['test_case']);
        $this->assertArrayHasKey('stdout', $results[$this->sampleTcA->id]);
        $this->assertArrayNotHasKey('input', $results[$this->hiddenTcA->id]['test_case']);
        $this->assertArrayNotHasKey('expected_output', $results[$this->hiddenTcA->id]['test_case']);
        $this->assertArrayNotHasKey('stdout', $results[$this->hiddenTcA->id]);
        $this->assertArrayNotHasKey('stderr', $results[$this->hiddenTcA->id]);

        // Giảng viên sở hữu khóa học vẫn thấy đầy đủ input/expected_output và stdout/stderr
        $lecSubRes = $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson("/api/submissions/{$submission->id}")
            ->assertStatus(200);
        $lecResults = collect($lecSubRes->json('data.results'))->keyBy('test_case_id');
        $this->assertArrayHasKey('input', $lecResults[$this->hiddenTcA->id]['test_case']);
        $this->assertArrayHasKey('expected_output', $lecResults[$this->hiddenTcA->id]['test_case']);
        $this->assertArrayHasKey('stdout', $lecResults[$this->hiddenTcA->id]);
    }

    public function test_submission_policies_scoping_and_lecturer_admin_test_submit(): void
    {
        Queue::fake();

        $subStu1 = Submission::create([
            'user_id' => $this->studentEnrolled->id,
            'assignment_id' => $this->assignmentA->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 50,
            'passed_count' => 1,
            'total_count' => 2,
            'overall_status' => 'partial',
            'submitted_at' => now(),
        ]);

        $subOtherCourse = Submission::create([
            'user_id' => $this->studentOther->id,
            'assignment_id' => $this->assignmentB->id,
            'source_code' => 'print(2)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 1,
            'total_count' => 1,
            'overall_status' => 'accepted',
            'submitted_at' => now(),
        ]);

        // Scoping GET /api/submissions
        $stu1Subs = $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/submissions')->assertStatus(200);
        $this->assertEquals([$subStu1->id], collect($stu1Subs->json('data'))->pluck('id')->all());

        $lecASubs = $this->actingAs($this->lecturerA, 'sanctum')->getJson('/api/submissions')->assertStatus(200);
        $this->assertEquals([$subStu1->id], collect($lecASubs->json('data'))->pluck('id')->all());

        $adminSubs = $this->actingAs($this->admin, 'sanctum')->getJson('/api/submissions')->assertStatus(200);
        $this->assertCount(2, $adminSubs->json('data'));

        // Policy show & status
        $this->actingAs($this->studentOther, 'sanctum')->getJson("/api/submissions/{$subStu1->id}")->assertStatus(403);
        $this->actingAs($this->studentOther, 'sanctum')->getJson("/api/submissions/{$subStu1->id}/status")->assertStatus(403);
        $this->actingAs($this->lecturerB, 'sanctum')->getJson("/api/submissions/{$subStu1->id}")->assertStatus(403);
        $this->actingAs($this->lecturerA, 'sanctum')->getJson("/api/submissions/{$subStu1->id}/status")->assertStatus(200);

        // Sinh viên chưa ghi danh không thể nộp bài
        $this->actingAs($this->studentOther, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/submit", ['source_code' => 'print(1)'])
            ->assertStatus(403);

        // Giảng viên sở hữu khóa và Admin được phép nộp thử (kể cả bài draft)
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentADraft->id}/submit", ['source_code' => 'print(1)'])
            ->assertStatus(201);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentADraft->id}/submit", ['source_code' => 'print(1)'])
            ->assertStatus(201);

        // Giảng viên B không thể nộp thử bài của Giảng viên A
        $this->actingAs($this->lecturerB, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/submit", ['source_code' => 'print(1)'])
            ->assertStatus(403);

        Queue::assertPushed(GradeSubmissionJob::class, 2);
    }

    public function test_judge0_metadata_endpoints_use_cache(): void
    {
        Cache::flush();

        Http::fake([
            '*/languages' => Http::response([['id' => 71, 'name' => 'Python (3.8.1)']], 200),
            '*/statuses' => Http::response([['id' => 3, 'description' => 'Accepted']], 200),
        ]);

        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/judge0/languages')->assertStatus(200);
        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/judge0/languages')->assertStatus(200);

        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/judge0/statuses')->assertStatus(200);
        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/judge0/statuses')->assertStatus(200);

        Http::assertSentCount(2);
    }

    public function test_admin_endpoints_and_patch_user_role(): void
    {
        $this->actingAs($this->lecturerA, 'sanctum')->getJson('/api/admin/users')->assertStatus(403);
        $this->actingAs($this->studentEnrolled, 'sanctum')->getJson('/api/admin/stats')->assertStatus(403);

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/users')->assertStatus(200);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/stats')->assertStatus(200);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/users/{$this->studentOther->id}/role", ['role' => 'lecturer'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role.name', 'lecturer');
    }

    public function test_rate_limiting_on_auth_and_submit(): void
    {
        Queue::fake();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'wrong@test.vn',
                'password' => 'wrong',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'wrong@test.vn',
            'password' => 'wrong',
        ])->assertStatus(429);

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($this->studentEnrolled, 'sanctum')
                ->postJson("/api/assignments/{$this->assignmentA->id}/submit", ['source_code' => 'print(1)'])
                ->assertStatus(201);
        }

        $this->actingAs($this->studentEnrolled, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/submit", ['source_code' => 'print(1)'])
            ->assertStatus(429);
    }

    public function test_submission_edge_cases_language_lock_empty_test_cases_and_polling_timeout(): void
    {
        Queue::fake();

        // 1. Nộp sai language_id so với quy định của bài tập (bài yêu cầu 71 nhưng gửi 54) -> 422
        $this->actingAs($this->studentEnrolled, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/submit", [
                'source_code' => 'int main() { return 0; }',
                'language_id' => 54,
            ])
            ->assertStatus(422);

        // 2. Bài tập published nhưng chưa có test case nào -> chặn sinh viên nộp với 422
        $emptyAssignment = Assignment::create([
            'course_id' => $this->courseA->id,
            'title' => 'Empty TC Assignment',
            'description' => 'No test cases yet',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->actingAs($this->studentEnrolled, 'sanctum')
            ->postJson("/api/assignments/{$emptyAssignment->id}/submit", [
                'source_code' => 'print(1)',
            ])
            ->assertStatus(422);

        // 3. Kiểm tra selective polling (chỉ hỏi lại token chưa xong) & đánh dấu error khi quá hạn polling
        SystemSetting::updateJudge0Settings([
            'polling_max_attempts' => 2,
            'polling_interval_ms' => 50,
        ]);

        $polledTokenGroups = [];
        Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$polledTokenGroups) {
            if ($request->method() === 'POST' && str_contains($request->url(), '/submissions/batch')) {
                return Http::response([['token' => 'tok-done'], ['token' => 'tok-stuck']], 201);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), '/submissions/batch')) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $tokens = explode(',', (string) ($query['tokens'] ?? ''));
                $polledTokenGroups[] = $tokens;

                $subs = [];
                foreach ($tokens as $tok) {
                    if ($tok === 'tok-done') {
                        $subs[] = [
                            'token' => 'tok-done',
                            'stdout' => base64_encode("1\n"),
                            'time' => '0.01',
                            'memory' => 4000,
                            'status' => ['id' => 3, 'description' => 'Accepted'],
                        ];
                    } else {
                        $subs[] = [
                            'token' => 'tok-stuck',
                            'stdout' => null,
                            'time' => null,
                            'memory' => null,
                            'status' => ['id' => 2, 'description' => 'Processing'],
                        ];
                    }
                }

                return Http::response(['submissions' => $subs], 200);
            }

            return Http::response([], 404);
        });

        $submission = Submission::create([
            'user_id' => $this->studentEnrolled->id,
            'assignment_id' => $this->assignmentA->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 2,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $graded = app(Judge0Service::class)->gradeSubmission($submission);

        // Lần 1 poll cả 2 token, lần 2 chỉ poll duy nhất 'tok-stuck'
        $this->assertEquals([['tok-done', 'tok-stuck'], ['tok-stuck']], $polledTokenGroups);
        // Do tok-stuck hết giờ vẫn Processing (status 2), trạng thái tổng phải là 'error' thay vì 'partial'/'wrong_answer'
        $this->assertEquals('error', $graded->overall_status);
    }
}
