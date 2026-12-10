<?php

namespace Tests\Feature;

use App\Jobs\GradeSubmissionJob;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Role;
use App\Models\Submission;
use App\Models\TestCase;
use App\Models\User;
use App\Services\Judge0Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase as BaseTestCase;

class Judge0GradingTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tạo roles cơ bản
        Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Sinh viên']);
        Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Giảng viên']);
        Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Quản trị viên']);
    }

    public function test_judge0_service_can_fetch_languages(): void
    {
        $service = app(Judge0Service::class);
        $languages = $service->getLanguages();

        $this->assertIsArray($languages);
        $this->assertNotEmpty($languages);
    }

    public function test_submission_accepted_all_test_cases(): void
    {
        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn A',
            'email' => 'student@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Lập trình Python cơ bản',
            'code' => 'PY101',
            'semester' => 'HK1-2026',
        ]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Tính tổng 2 số nguyên',
            'description' => 'Nhập a và b từ bàn phím, in ra a + b',
            'language_id' => 71, // Python 3
            'language_name' => 'Python 3',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "3\n4\n",
            'expected_output' => "7\n",
            'score' => 50,
            'is_sample' => true,
            'order' => 1,
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "10\n20\n",
            'expected_output' => "30\n",
            'score' => 50,
            'is_sample' => false,
            'order' => 2,
        ]);

        $correctCode = "a = int(input())\nb = int(input())\nprint(a + b)\n";

        $submission = Submission::create([
            'user_id' => $student->id,
            'assignment_id' => $assignment->id,
            'source_code' => $correctCode,
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 2,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $service = app(Judge0Service::class);
        $gradedSubmission = $service->gradeSubmission($submission);

        $this->assertEquals('accepted', $gradedSubmission->overall_status);
        $this->assertEquals(100, $gradedSubmission->total_score);
        $this->assertEquals(2, $gradedSubmission->passed_count);
        $this->assertEquals(2, $gradedSubmission->total_count);
        $this->assertCount(2, $gradedSubmission->results);

        foreach ($gradedSubmission->results as $result) {
            $this->assertTrue($result->passed);
            $this->assertEquals(3, $result->status_id); // Accepted
            $this->assertEquals(50, $result->score);
            $this->assertNotEmpty($result->judge0_token);
        }
    }

    public function test_submission_wrong_answer(): void
    {
        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam2@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn B',
            'email' => 'student2@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Python Nâng Cao',
            'code' => 'PY102',
            'semester' => 'HK1-2026',
        ]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Tính tích 2 số nguyên',
            'description' => 'Nhập a và b từ bàn phím, in ra a * b',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "3\n4\n",
            'expected_output' => "12\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        // Code sai: in ra tổng thay vì tích
        $wrongCode = "a = int(input())\nb = int(input())\nprint(a + b)\n";

        $submission = Submission::create([
            'user_id' => $student->id,
            'assignment_id' => $assignment->id,
            'source_code' => $wrongCode,
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 1,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $service = app(Judge0Service::class);
        $gradedSubmission = $service->gradeSubmission($submission);

        $this->assertEquals('wrong_answer', $gradedSubmission->overall_status);
        $this->assertEquals(0, $gradedSubmission->total_score);
        $this->assertEquals(0, $gradedSubmission->passed_count);
        $this->assertFalse($gradedSubmission->results->first()->passed);
        $this->assertEquals(4, $gradedSubmission->results->first()->status_id); // Wrong Answer
    }

    public function test_submission_syntax_or_runtime_error(): void
    {
        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam3@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn C',
            'email' => 'student3@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Python Lỗi',
            'code' => 'PY103',
            'semester' => 'HK1-2026',
        ]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Bài tập syntax error',
            'description' => 'Test lỗi runtime/syntax',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "3\n",
            'expected_output' => "3\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        // Code có lỗi runtime (NameError)
        $errorCode = "print(undefined_variable_error)\n";

        $submission = Submission::create([
            'user_id' => $student->id,
            'assignment_id' => $assignment->id,
            'source_code' => $errorCode,
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 1,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $service = app(Judge0Service::class);
        $gradedSubmission = $service->gradeSubmission($submission);

        $this->assertEquals('error', $gradedSubmission->overall_status);
        $this->assertEquals(0, $gradedSubmission->total_score);
        $this->assertEquals(0, $gradedSubmission->passed_count);
        $this->assertFalse($gradedSubmission->results->first()->passed);
        $this->assertNotEmpty($gradedSubmission->results->first()->stderr);
    }

    public function test_submission_partial_score(): void
    {
        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam4@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn D',
            'email' => 'student4@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Python Điểm một phần',
            'code' => 'PY104',
            'semester' => 'HK1-2026',
        ]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Bài tập kiểm tra điều kiện',
            'description' => 'Test điểm 1 phần',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "1\n",
            'expected_output' => "one\n",
            'score' => 60,
            'is_sample' => true,
            'order' => 1,
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "2\n",
            'expected_output' => "two\n",
            'score' => 40,
            'is_sample' => false,
            'order' => 2,
        ]);

        // Code chỉ đúng test case 1 (luôn in "one")
        $partialCode = "print('one')\n";

        $submission = Submission::create([
            'user_id' => $student->id,
            'assignment_id' => $assignment->id,
            'source_code' => $partialCode,
            'language_id' => 71,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => 2,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $service = app(Judge0Service::class);
        $gradedSubmission = $service->gradeSubmission($submission);

        $this->assertEquals('partial', $gradedSubmission->overall_status);
        $this->assertEquals(60, $gradedSubmission->total_score);
        $this->assertEquals(1, $gradedSubmission->passed_count);
        $this->assertEquals(2, $gradedSubmission->total_count);
    }

    public function test_student_submit_via_api_endpoint(): void
    {
        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam5@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn E',
            'email' => 'student5@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Python API Test',
            'code' => 'PY105',
            'semester' => 'HK1-2026',
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Tổng hai số qua API',
            'description' => 'Test API nộp bài',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "5\n10\n",
            'expected_output' => "15\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        $correctCode = "x = int(input())\ny = int(input())\nprint(x + y)\n";

        $response = $this->actingAs($student, 'sanctum')
            ->postJson("/api/assignments/{$assignment->id}/submit", [
                'source_code' => $correctCode,
                'language_id' => 71,
            ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.overall_status', 'accepted');
        $response->assertJsonPath('data.total_score', 100);
        $response->assertJsonPath('data.passed_count', 1);
        $response->assertJsonPath('data.total_count', 1);

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'overall_status' => 'accepted',
            'total_score' => 100,
        ]);

        $this->assertDatabaseHas('submission_results', [
            'passed' => true,
            'score' => 100,
            'status_id' => 3,
        ]);
    }

    public function test_student_submit_dispatches_grade_submission_job(): void
    {
        Queue::fake();

        $studentRole = Role::where('name', 'student')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();

        $lecturer = User::create([
            'name' => 'Thầy Nam',
            'email' => 'nam6@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $lecturerRole->id,
        ]);

        $student = User::create([
            'name' => 'Nguyễn Văn F',
            'email' => 'student6@codepass.vn',
            'password' => bcrypt('123456'),
            'role_id' => $studentRole->id,
        ]);

        $course = Course::create([
            'user_id' => $lecturer->id,
            'name' => 'Python Queue Test',
            'code' => 'PY106',
            'semester' => 'HK1-2026',
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'title' => 'Queue Test Assignment',
            'description' => 'Kiểm tra đẩy job vào hàng đợi',
            'language_id' => 71,
            'language_name' => 'Python 3',
            'max_score' => 100,
            'time_limit' => 2000,
            'memory_limit' => 128000,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(7),
            'status' => 'published',
        ]);

        TestCase::create([
            'assignment_id' => $assignment->id,
            'input' => "1\n2\n",
            'expected_output' => "3\n",
            'score' => 100,
            'is_sample' => true,
            'order' => 1,
        ]);

        $response = $this->actingAs($student, 'sanctum')
            ->postJson("/api/assignments/{$assignment->id}/submit", [
                'source_code' => "print(int(input()) + int(input()))\n",
                'language_id' => 71,
            ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.overall_status', 'pending');

        $submissionId = $response->json('data.id');
        Queue::assertPushed(GradeSubmissionJob::class, function (GradeSubmissionJob $job) use ($submissionId) {
            return $job->submissionId === $submissionId;
        });
    }
}
