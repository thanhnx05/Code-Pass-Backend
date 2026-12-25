<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\Role;
use App\Models\Submission;
use App\Models\TestCase as AssignmentTestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourseManagementExtensionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $lecturerA;
    private User $lecturerB;
    private User $student1;
    private User $student2;
    private Course $courseA;
    private Course $courseB;
    private Assignment $assignmentA;
    private Assignment $assignmentB;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Admin']);
        $lecturerRole = Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Lecturer']);
        $studentRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Student']);

        $this->admin = User::create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Ext',
            'email' => 'admin.ext@codepass.vn',
            'password' => Hash::make('123456'),
        ]);

        $this->lecturerA = User::create([
            'role_id' => $lecturerRole->id,
            'name' => 'Giảng viên A',
            'email' => 'leca.ext@codepass.vn',
            'password' => Hash::make('123456'),
        ]);

        $this->lecturerB = User::create([
            'role_id' => $lecturerRole->id,
            'name' => 'Giảng viên B',
            'email' => 'lecb.ext@codepass.vn',
            'password' => Hash::make('123456'),
        ]);

        $this->student1 = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Nguyễn Văn Minh',
            'email' => 'minh.ext@codepass.vn',
            'student_id' => 'SV88001',
            'password' => Hash::make('123456'),
        ]);

        $this->student2 = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Trần Thị Hoa',
            'email' => 'hoa.ext@codepass.vn',
            'student_id' => 'SV88002',
            'password' => Hash::make('123456'),
        ]);

        $this->courseA = Course::create([
            'user_id' => $this->lecturerA->id,
            'name' => 'Lập trình Web Nâng cao',
            'code' => 'WEB301',
            'semester' => '2026-1',
            'status' => 'active',
        ]);

        $this->courseB = Course::create([
            'user_id' => $this->lecturerB->id,
            'name' => 'Cơ sở dữ liệu phân tán',
            'code' => 'DB401',
            'semester' => '2026-1',
            'status' => 'active',
        ]);

        $this->courseA->students()->attach($this->student1->id, ['enrolled_at' => now()->subDay()]);

        $this->assignmentA = Assignment::create([
            'course_id' => $this->courseA->id,
            'title' => 'Bài tập Web 1',
            'description' => 'Mô tả 1',
            'language_id' => 71,
            'language_name' => 'Python (3.8.1)',
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        $this->assignmentB = Assignment::create([
            'course_id' => $this->courseB->id,
            'title' => 'Bài tập DB 1',
            'description' => 'Mô tả 2',
            'language_id' => 71,
            'language_name' => 'Python (3.8.1)',
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);
    }

    public function test_cors_headers_allow_local_frontend_origin(): void
    {
        $res = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/courses');

        $res->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }

    public function test_lecturer_can_list_search_and_remove_students_in_course(): void
    {
        // GV A xem danh sách SV trong lớp A (có phân trang & tìm kiếm ?q=)
        $res = $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/students?q=SV88001&per_page=10");

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->student1->id)
            ->assertJsonPath('meta.total', 1);
        $this->assertStringEndsWith('Z', (string) $res->json('data.0.enrolled_at'));

        // GV B và SV chưa vào lớp bị chặn 403
        $this->actingAs($this->lecturerB, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/students")
            ->assertStatus(403);

        $this->actingAs($this->student2, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/students")
            ->assertStatus(403);

        // SV không được tự gọi API gỡ sinh viên -> 403
        $this->actingAs($this->student1, 'sanctum')
            ->deleteJson("/api/courses/{$this->courseA->id}/students/{$this->student1->id}")
            ->assertStatus(403);

        // GV B không được gỡ SV của lớp A -> 403
        $this->actingAs($this->lecturerB, 'sanctum')
            ->deleteJson("/api/courses/{$this->courseA->id}/students/{$this->student1->id}")
            ->assertStatus(403);

        // GV A gỡ SV1 khỏi lớp A -> 200
        $this->actingAs($this->lecturerA, 'sanctum')
            ->deleteJson("/api/courses/{$this->courseA->id}/students/{$this->student1->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Đã xóa sinh viên khỏi khóa học thành công.');

        // Gỡ lại lần nữa -> 404
        $this->actingAs($this->lecturerA, 'sanctum')
            ->deleteJson("/api/courses/{$this->courseA->id}/students/{$this->student1->id}")
            ->assertStatus(404);
    }

    public function test_lecturer_can_list_filter_and_deactivate_course_invitations(): void
    {
        $invActive = CourseInvitation::create([
            'course_id' => $this->courseA->id,
            'code' => 'ACTV1234',
            'max_uses' => 50,
            'is_active' => true,
        ]);

        CourseInvitation::create([
            'course_id' => $this->courseA->id,
            'code' => 'DEAD5678',
            'max_uses' => 50,
            'is_active' => false,
        ]);

        $invOtherCourse = CourseInvitation::create([
            'course_id' => $this->courseB->id,
            'code' => 'OTHR9999',
            'max_uses' => 50,
            'is_active' => true,
        ]);

        // GV A lọc mã đang hoạt động
        $res = $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/invitations?is_active=true&q=ACTV");

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'ACTV1234')
            ->assertJsonPath('meta.total', 1);

        // SV và GV B bị chặn 403
        $this->actingAs($this->student1, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/invitations")
            ->assertStatus(403);

        $this->actingAs($this->lecturerB, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/invitations")
            ->assertStatus(403);

        // Vô hiệu hóa mã không thuộc khóa A -> 404
        $this->actingAs($this->lecturerA, 'sanctum')
            ->patchJson("/api/courses/{$this->courseA->id}/invitations/{$invOtherCourse->id}/deactivate")
            ->assertStatus(404);

        // GV A vô hiệu hóa mã thuộc khóa A -> 200
        $this->actingAs($this->lecturerA, 'sanctum')
            ->patchJson("/api/courses/{$this->courseA->id}/invitations/{$invActive->id}/deactivate")
            ->assertStatus(200)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.is_valid', false);
    }

    public function test_trashed_and_restore_for_courses_and_assignments(): void
    {
        $this->courseA->delete();
        $this->courseB->delete();
        $this->assignmentA->delete();
        $this->assignmentB->delete();

        // Student bị chặn 403 trên thùng rác
        $this->actingAs($this->student1, 'sanctum')
            ->getJson('/api/courses/trashed')
            ->assertStatus(403);

        $this->actingAs($this->student1, 'sanctum')
            ->getJson('/api/assignments/trashed')
            ->assertStatus(403);

        // GV A chỉ thấy khóa học đã xóa của mình
        $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson('/api/courses/trashed?q=WEB301')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->courseA->id)
            ->assertJsonPath('meta.total', 1);

        // GV A không được khôi phục khóa của GV B -> 403
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/courses/{$this->courseB->id}/restore")
            ->assertStatus(403);

        // GV A khôi phục khóa A -> 200
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/courses/{$this->courseA->id}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $this->courseA->id);

        $this->assertDatabaseHas('courses', ['id' => $this->courseA->id, 'deleted_at' => null]);

        // GV A chỉ thấy bài tập đã xóa của mình
        $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson('/api/assignments/trashed?q=Web')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->assignmentA->id);

        // GV A không được khôi phục bài của GV B -> 403
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentB->id}/restore")
            ->assertStatus(403);

        // GV A khôi phục bài tập A -> 200
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $this->assignmentA->id);

        // Admin thấy khóa B còn lại trong thùng rác
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/courses/trashed')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $this->courseB->id);
    }

    public function test_archived_course_is_read_only_for_join_invitations_and_student_submissions(): void
    {
        $archivedInvitation = CourseInvitation::create([
            'course_id' => $this->courseA->id,
            'code' => 'ARCHIVED1',
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);

        AssignmentTestCase::create([
            'assignment_id' => $this->assignmentA->id,
            'input' => "1 2\n",
            'expected_output' => "3\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        $existingSubmission = Submission::create([
            'user_id' => $this->student1->id,
            'assignment_id' => $this->assignmentA->id,
            'source_code' => 'print(3)',
            'language_id' => 71,
            'total_score' => 100,
            'passed_count' => 1,
            'total_count' => 1,
            'overall_status' => 'accepted',
            'submitted_at' => now(),
        ]);

        $this->courseA->update(['status' => 'archived']);

        // Giảng viên không thể tạo mã mời mới cho khóa học đã lưu trữ
        $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson("/api/courses/{$this->courseA->id}/invitations", ['max_uses' => 10])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Khóa học này đã được lưu trữ, không thể tạo mã mời mới.');

        // Sinh viên chưa ghi danh không thể tham gia lớp đã lưu trữ bằng mã mời cũ
        $this->actingAs($this->student2, 'sanctum')
            ->postJson('/api/courses/join', ['code' => 'ARCHIVED1'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Khóa học này đã được lưu trữ, không thể tham gia bằng mã mời.');

        $this->assertFalse($this->courseA->fresh()->students()->where('users.id', $this->student2->id)->exists());
        $this->assertSame(0, $archivedInvitation->fresh()->uses_count);

        // Sinh viên không thể tham gia khóa học đã bị xóa mềm bằng mã mời cũ
        CourseInvitation::create([
            'course_id' => $this->courseB->id,
            'code' => 'DELETED1',
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => now()->addDays(7),
            'is_active' => true,
        ]);
        $this->courseB->delete();

        $this->actingAs($this->student2, 'sanctum')
            ->postJson('/api/courses/join', ['code' => 'DELETED1'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Khóa học gắn với mã mời không còn tồn tại.');

        // Sinh viên đã ghi danh không thể nộp bài mới trong khóa học đã lưu trữ
        $this->actingAs($this->student1, 'sanctum')
            ->postJson("/api/assignments/{$this->assignmentA->id}/submit", [
                'source_code' => 'print(3)',
                'language_id' => 71,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Khóa học này đã được lưu trữ, không thể nộp bài mới.');

        // Các quyền chỉ đọc (read-only) vẫn hoạt động bình thường
        $this->actingAs($this->student1, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'archived');

        $this->actingAs($this->student1, 'sanctum')
            ->getJson("/api/assignments/{$this->assignmentA->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $this->assignmentA->id);

        $this->actingAs($this->student1, 'sanctum')
            ->getJson("/api/courses/{$this->courseA->id}/leaderboard")
            ->assertStatus(200);

        $this->actingAs($this->student1, 'sanctum')
            ->getJson('/api/submissions')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $existingSubmission->id);
    }

    public function test_admin_can_assign_and_reassign_course_lecturer_while_lecturer_cannot_spoof_owner(): void
    {
        $lockedLecturer = User::create([
            'role_id' => $this->lecturerA->role_id,
            'name' => 'Giảng viên Khóa',
            'email' => 'locked.lec@codepass.vn',
            'password' => Hash::make('123456'),
            'is_active' => false,
            'locked_at' => now(),
        ]);

        // 1. Admin tạo lớp thiếu hoặc truyền null lecturer_id -> 422
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'CS201',
                'semester' => '2026-2',
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.lecturer_id.0', 'Vui lòng chọn giảng viên phụ trách khóa học.');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'CS201',
                'semester' => '2026-2',
                'lecturer_id' => null,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.lecturer_id.0', 'Vui lòng chọn giảng viên phụ trách khóa học.');

        // 2. Admin gán student, admin, hoặc giảng viên bị khóa -> 422
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'CS201',
                'semester' => '2026-2',
                'lecturer_id' => $this->student1->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.lecturer_id.0', 'Người được phân công phụ trách khóa học phải có vai trò Giảng viên.');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'CS201',
                'semester' => '2026-2',
                'lecturer_id' => $this->admin->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.lecturer_id.0', 'Người được phân công phụ trách khóa học phải có vai trò Giảng viên.');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'CS201',
                'semester' => '2026-2',
                'lecturer_id' => $lockedLecturer->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.lecturer_id.0', 'Không thể phân công khóa học cho tài khoản giảng viên đang bị khóa.');

        // 3. Admin tạo lớp gán lecturerA -> 201, lecturerA thấy và sửa được
        $createRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Cấu trúc dữ liệu',
                'code' => 'cs201',
                'semester' => '2026-2',
                'lecturer_id' => $this->lecturerA->id,
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.code', 'CS201')
            ->assertJsonPath('data.user_id', $this->lecturerA->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerA->id);

        $assignedCourseId = $createRes->json('data.id');

        $lecAList = $this->actingAs($this->lecturerA, 'sanctum')
            ->getJson('/api/courses?q=CS201')
            ->assertStatus(200);
        $this->assertContains($assignedCourseId, collect($lecAList->json('data'))->pluck('id')->all());

        $this->actingAs($this->lecturerA, 'sanctum')
            ->putJson("/api/courses/{$assignedCourseId}", [
                'description' => 'GV A cập nhật đề cương',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user_id', $this->lecturerA->id);

        // 4. Admin PUT không gửi lecturer_id -> giữ nguyên lecturerA
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/courses/{$assignedCourseId}", [
                'name' => 'Cấu trúc dữ liệu & Giải thuật',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Cấu trúc dữ liệu & Giải thuật')
            ->assertJsonPath('data.user_id', $this->lecturerA->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerA->id);

        // 5. Admin PUT chuyển giao sang lecturerB -> 200 (lecturerB sửa được 200, lecturerA sửa bị 403)
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/courses/{$assignedCourseId}", [
                'lecturer_id' => $this->lecturerB->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user_id', $this->lecturerB->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerB->id);

        $this->actingAs($this->lecturerB, 'sanctum')
            ->putJson("/api/courses/{$assignedCourseId}", [
                'description' => 'GV B tiếp nhận lớp',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.description', 'GV B tiếp nhận lớp');

        $this->actingAs($this->lecturerA, 'sanctum')
            ->putJson("/api/courses/{$assignedCourseId}", [
                'description' => 'GV A cố sửa sau khi chuyển giao',
            ])
            ->assertStatus(403);

        // 6. Giảng viên tự tạo lớp không cần lecturer_id -> 201 thuộc về mình
        $ownRes = $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Lập trình hướng đối tượng',
                'code' => 'OOP101',
                'semester' => '2026-2',
            ]);

        $ownRes->assertStatus(201)
            ->assertJsonPath('data.user_id', $this->lecturerA->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerA->id);

        // 7 & 8. Giảng viên cố gửi lecturer_id người khác khi POST / PUT -> bị bỏ qua, không giả mạo được chủ sở hữu
        $spoofPostRes = $this->actingAs($this->lecturerA, 'sanctum')
            ->postJson('/api/courses', [
                'name' => 'Mạng máy tính',
                'code' => 'NET202',
                'semester' => '2026-2',
                'lecturer_id' => $this->lecturerB->id,
            ]);

        $spoofPostRes->assertStatus(201)
            ->assertJsonPath('data.user_id', $this->lecturerA->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerA->id);

        $spoofCourseId = $spoofPostRes->json('data.id');

        $this->actingAs($this->lecturerA, 'sanctum')
            ->putJson("/api/courses/{$spoofCourseId}", [
                'name' => 'Mạng máy tính Nâng cao',
                'lecturer_id' => $this->lecturerB->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Mạng máy tính Nâng cao')
            ->assertJsonPath('data.user_id', $this->lecturerA->id)
            ->assertJsonPath('data.lecturer.id', $this->lecturerA->id);
    }
}
