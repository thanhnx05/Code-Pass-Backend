<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Role;
use App\Models\Submission;
use App\Models\TestCase as AssignmentTestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ListPaginationAndFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $lecturer;
    private User $student;
    private Course $courseActive;
    private Course $courseArchived;
    private Assignment $asgPublished;
    private Assignment $asgDraft;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Quản trị viên']);
        $lecturerRole = Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Giảng viên']);
        $studentRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Sinh viên']);

        $this->admin = User::create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Test',
            'email' => 'admin.list@codepass.vn',
            'password' => Hash::make('123456'),
            'is_active' => true,
        ]);

        $this->lecturer = User::create([
            'role_id' => $lecturerRole->id,
            'name' => 'Giảng viên Test',
            'email' => 'lec.list@codepass.vn',
            'password' => Hash::make('123456'),
            'is_active' => true,
        ]);

        $this->student = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Nguyễn Văn Hùng',
            'email' => 'hung.nv@codepass.vn',
            'student_id' => 'SV99001',
            'password' => Hash::make('123456'),
            'is_active' => true,
        ]);

        User::create([
            'role_id' => $studentRole->id,
            'name' => 'Tài khoản bị khóa',
            'email' => 'locked.list@codepass.vn',
            'student_id' => 'SV99002',
            'password' => Hash::make('123456'),
            'is_active' => false,
        ]);

        $this->courseActive = Course::create([
            'user_id' => $this->lecturer->id,
            'name' => 'Lập trình Python Nâng cao',
            'code' => 'PY201',
            'description' => 'Khóa học Python chuyên sâu',
            'semester' => '2026-1',
            'status' => 'active',
        ]);

        $this->courseArchived = Course::create([
            'user_id' => $this->lecturer->id,
            'name' => 'Nhập môn C++',
            'code' => 'CPP101',
            'description' => 'Khóa học C++ học kỳ cũ',
            'semester' => '2025-2',
            'status' => 'archived',
        ]);

        $this->student->enrolledCourses()->attach([
            $this->courseActive->id => ['enrolled_at' => now()->subDays(2)],
            $this->courseArchived->id => ['enrolled_at' => now()->subDays(1)],
        ]);

        $this->asgPublished = Assignment::create([
            'course_id' => $this->courseActive->id,
            'title' => 'Tính tổng mảng Python',
            'description' => 'Nhập mảng và tính tổng',
            'language_id' => 71,
            'language_name' => 'Python (3.8.1)',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->asgDraft = Assignment::create([
            'course_id' => $this->courseActive->id,
            'title' => 'Bài tập nháp C++',
            'description' => 'Chưa công bố',
            'language_id' => 54,
            'language_name' => 'C++ (GCC 9.2.0)',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'draft',
        ]);

        Submission::create([
            'user_id' => $this->student->id,
            'assignment_id' => $this->asgPublished->id,
            'source_code' => 'print(1)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 2,
            'total_count' => 2,
            'overall_status' => 'accepted',
            'submitted_at' => now()->subHour(),
        ]);

        Submission::create([
            'user_id' => $this->student->id,
            'assignment_id' => $this->asgPublished->id,
            'source_code' => 'print(0)',
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 2,
            'overall_status' => 'wrong_answer',
            'submitted_at' => now(),
        ]);
    }

    public function test_courses_index_supports_pagination_filter_search_and_validation(): void
    {
        $res = $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/courses?per_page=1&page=1');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.total_pages', 2)
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('meta.links');

        $searchRes = $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/courses?q=PY201&status=active&semester=2026-1');

        $searchRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'PY201');

        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/courses?status=invalid&per_page=999')
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['status', 'per_page']]);
    }

    public function test_assignments_index_supports_pagination_filter_search_and_student_cannot_bypass_draft(): void
    {
        // Sinh viên tìm kiếm bài đã công bố
        $stuRes = $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/assignments?q=Python&language_id=71&per_page=5');

        $stuRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->asgPublished->id)
            ->assertJsonPath('meta.per_page', 5);

        // Sinh viên cố lọc status=draft vẫn không thấy bài nháp
        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/assignments?status=draft')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // Giảng viên lọc status=draft thấy đúng bài nháp
        $this->actingAs($this->lecturer, 'sanctum')
            ->getJson('/api/assignments?status=draft')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->asgDraft->id);

        // Query không hợp lệ trả 422
        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/assignments?status=unknown')
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['status']]);
    }

    public function test_submissions_index_supports_pagination_filter_and_search(): void
    {
        $res = $this->actingAs($this->student, 'sanctum')
            ->getJson("/api/submissions?course_id={$this->courseActive->id}&status=accepted&per_page=1");

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.overall_status', 'accepted')
            ->assertJsonPath('meta.per_page', 1);

        // Giảng viên tìm theo MSSV sinh viên
        $lecSearch = $this->actingAs($this->lecturer, 'sanctum')
            ->getJson('/api/submissions?q=SV99001');

        $lecSearch->assertStatus(200)
            ->assertJsonPath('meta.total', 2);

        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/submissions?status=invalid_status')
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['status']]);
    }

    public function test_admin_users_index_supports_per_page_filter_search_and_validation(): void
    {
        $res = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?role=student&is_active=false&per_page=1');

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'locked.list@codepass.vn')
            ->assertJsonPath('meta.per_page', 1);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?role=superadmin')
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['role']]);
    }

    public function test_test_cases_index_supports_pagination_filter_and_search(): void
    {
        AssignmentTestCase::create([
            'assignment_id' => $this->asgPublished->id,
            'input' => "1 2\n",
            'expected_output' => "3\n",
            'score' => 50,
            'is_sample' => true,
            'order' => 1,
        ]);

        AssignmentTestCase::create([
            'assignment_id' => $this->asgPublished->id,
            'input' => "10 20\n",
            'expected_output' => "30\n",
            'score' => 50,
            'is_sample' => false,
            'order' => 2,
        ]);

        $res = $this->actingAs($this->lecturer, 'sanctum')
            ->getJson("/api/assignments/{$this->asgPublished->id}/test-cases?is_sample=false&per_page=1");

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_sample', false)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.total_pages', 1)
            ->assertJsonMissingPath('links');

        $searchRes = $this->actingAs($this->lecturer, 'sanctum')
            ->getJson("/api/assignments/{$this->asgPublished->id}/test-cases?q=20");

        $searchRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.expected_output', "30\n");
    }

    public function test_security_hardening_join_course_role_priority_and_enrolled_at_iso(): void
    {
        // 1. Lecturer và Admin bị chặn 403 khi gọi POST /api/courses/join
        $this->actingAs($this->lecturer, 'sanctum')
            ->postJson('/api/courses/join', ['code' => 'ANYCODE1'])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Bạn không có quyền thực hiện chức năng này.');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses/join', ['code' => 'ANYCODE1'])
            ->assertStatus(403);

        // 2. CheckRole chạy trước Route Model Binding (ID không tồn tại vẫn trả 403, không lộ 404)
        $this->actingAs($this->lecturer, 'sanctum')
            ->patchJson('/api/admin/users/999999/role', ['role' => 'student'])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Bạn không có quyền thực hiện chức năng này.');

        // 3. enrolled_at trong CourseResource được chuẩn hóa ISO-8601 UTC (đuôi Z)
        $courseRes = $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/courses?per_page=1');

        $courseRes->assertStatus(200);
        $enrolledAt = (string) $courseRes->json('data.0.enrolled_at');
        $this->assertStringEndsWith('Z', $enrolledAt);
    }
}
