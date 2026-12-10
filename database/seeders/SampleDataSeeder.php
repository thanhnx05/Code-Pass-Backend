<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\Submission;
use App\Models\SubmissionResult;
use App\Models\SystemSetting;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    /**
     * Thêm 10 bản ghi mẫu cho từng bảng nghiệp vụ đang trống trong database.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $lecturers = User::whereHas('role', fn ($q) => $q->where('name', 'lecturer'))
            ->orderBy('id')
            ->get();

        $students = User::whereHas('role', fn ($q) => $q->where('name', 'student'))
            ->orderBy('id')
            ->get();

        if ($lecturers->isEmpty() || $students->isEmpty()) {
            $this->command?->warn('Cần chạy RoleSeeder và UserSeeder trước khi chạy SampleDataSeeder.');
            return;
        }

        // 1. Bảng courses (10 bản ghi)
        if (Course::count() === 0) {
            $coursesData = [
                ['code' => 'CS101', 'name' => 'Nhập môn Lập trình C++', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Cung cấp kiến thức cơ bản về biến, vòng lặp, hàm và mảng trong C++.'],
                ['code' => 'CS102', 'name' => 'Cấu trúc Dữ liệu & Giải thuật', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Nghiên cứu danh sách liên kết, ngăn xếp, hàng đợi, cây, đồ thị và thuật toán sắp xếp.'],
                ['code' => 'CS201', 'name' => 'Lập trình Hướng đối tượng Java', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Tìm hiểu đóng gói, kế thừa, đa hình và trừu tượng với ngôn ngữ Java.'],
                ['code' => 'CS202', 'name' => 'Lập trình Python Cơ bản', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Làm quen cú pháp Python, xử lý chuỗi, tệp tin và thư viện chuẩn.'],
                ['code' => 'CS203', 'name' => 'Lập trình Web với PHP & Laravel', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Xây dựng RESTful API và ứng dụng web hiện đại với Laravel framework.'],
                ['code' => 'CS204', 'name' => 'Cơ sở Dữ liệu Quan hệ', 'semester' => '2026-1', 'status' => 'active', 'description' => 'Thiết kế lược đồ CSDL, chuẩn hóa dữ liệu và truy vấn SQL nâng cao.'],
                ['code' => 'CS301', 'name' => 'Lập trình C Nâng cao', 'semester' => '2026-2', 'status' => 'active', 'description' => 'Quản lý bộ nhớ động, con trỏ, cấu trúc và thao tác hệ thống trong C.'],
                ['code' => 'CS302', 'name' => 'Phân tích & Thiết kế Thuật toán', 'semester' => '2026-2', 'status' => 'active', 'description' => 'Chia để trị, tham lam, quy hoạch động và quay lui trên các bài toán tối ưu.'],
                ['code' => 'CS303', 'name' => 'Lập trình JavaScript & Node.js', 'semester' => '2025-2', 'status' => 'archived', 'description' => 'Lập trình bất đồng bộ, Express.js và xử lý dữ liệu JSON phía máy chủ.'],
                ['code' => 'CS304', 'name' => 'Thực hành Lập trình Thi đấu', 'semester' => '2025-2', 'status' => 'archived', 'description' => 'Rèn luyện kỹ năng giải bài toán thuật toán tốc độ cao theo chuẩn ICPC.'],
            ];

            foreach ($coursesData as $index => $item) {
                Course::create([
                    'user_id' => $lecturers[$index % $lecturers->count()]->id,
                    'name' => $item['name'],
                    'code' => $item['code'],
                    'description' => $item['description'],
                    'semester' => $item['semester'],
                    'status' => $item['status'],
                ]);
            }
        }

        $courses = Course::orderBy('id')->get();

        // 2. Bảng course_user (10 bản ghi)
        if (DB::table('course_user')->count() === 0 && $courses->count() >= 5) {
            $enrollPairs = [
                [0, 0], [0, 1], [0, 2], [0, 3],
                [1, 0], [1, 1], [1, 4],
                [2, 2], [3, 3], [4, 5],
            ];

            $rows = [];
            foreach ($enrollPairs as $idx => [$courseIdx, $studentIdx]) {
                $course = $courses[$courseIdx % $courses->count()];
                $student = $students[$studentIdx % $students->count()];
                $enrolledAt = $now->copy()->subDays(15 - $idx);

                $rows[] = [
                    'course_id' => $course->id,
                    'user_id' => $student->id,
                    'enrolled_at' => $enrolledAt,
                    'created_at' => $enrolledAt,
                    'updated_at' => $enrolledAt,
                ];
            }

            DB::table('course_user')->insert($rows);
        }

        // 3. Bảng course_invitations (10 bản ghi)
        if (CourseInvitation::count() === 0) {
            foreach ($courses->take(10) as $index => $course) {
                CourseInvitation::create([
                    'course_id' => $course->id,
                    'code' => sprintf('CP26INV%02d', $index + 1),
                    'max_uses' => $index < 8 ? 60 : 30,
                    'uses_count' => $index < 5 ? ($index + 1) : 0,
                    'expires_at' => $index < 8
                        ? $now->copy()->addDays(30 + $index * 5)
                        : $now->copy()->subDays(5),
                    'is_active' => $index < 8,
                ]);
            }
        }

        // 4. Bảng assignments (10 bản ghi)
        if (Assignment::count() === 0) {
            $assignmentsData = [
                [
                    'title' => 'Bài 1: Tính tổng hai số nguyên',
                    'description' => 'Viết chương trình nhập vào hai số nguyên a và b, in ra tổng a + b.',
                    'language_id' => 71,
                    'language_name' => 'Python (3.8.1)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 2: Kiểm tra số nguyên tố',
                    'description' => 'Nhập số nguyên dương n. In ra YES nếu n là số nguyên tố, ngược lại in NO.',
                    'language_id' => 54,
                    'language_name' => 'C++ (GCC 9.2.0)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 3: Đảo ngược chuỗi ký tự',
                    'description' => 'Cho một chuỗi s không chứa khoảng trắng, hãy in ra chuỗi đảo ngược của s.',
                    'language_id' => 71,
                    'language_name' => 'Python (3.8.1)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 4: Tìm ước chung lớn nhất',
                    'description' => 'Nhập hai số nguyên dương a và b, in ra ước chung lớn nhất GCD(a, b).',
                    'language_id' => 54,
                    'language_name' => 'C++ (GCC 9.2.0)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 5: Sắp xếp mảng tăng dần',
                    'description' => 'Nhập số nguyên n và n phần tử mảng. In ra mảng sau khi sắp xếp tăng dần.',
                    'language_id' => 62,
                    'language_name' => 'Java (OpenJDK 13.0.1)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 6: Tính số Fibonacci thứ n',
                    'description' => 'Nhập n (0 <= n <= 45), in ra số Fibonacci thứ n với F(0)=0, F(1)=1.',
                    'language_id' => 71,
                    'language_name' => 'Python (3.8.1)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 7: Kiểm tra chuỗi đối xứng',
                    'description' => 'Kiểm tra chuỗi s có phải là palindrome hay không, in YES hoặc NO.',
                    'language_id' => 50,
                    'language_name' => 'C (GCC 9.2.0)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 8: Tìm phần tử lớn thứ hai',
                    'description' => 'Tìm giá trị lớn thứ hai phân biệt trong mảng số nguyên n phần tử.',
                    'language_id' => 54,
                    'language_name' => 'C++ (GCC 9.2.0)',
                    'status' => 'published',
                ],
                [
                    'title' => 'Bài 9: Đếm số từ trong câu',
                    'description' => 'Nhập một dòng văn bản, đếm và in ra số lượng từ phân tách bởi khoảng trắng.',
                    'language_id' => 63,
                    'language_name' => 'JavaScript (Node.js 12.14.0)',
                    'status' => 'closed',
                ],
                [
                    'title' => 'Bài 10: Tìm kiếm nhị phân trên mảng',
                    'description' => 'Cho mảng đã sắp xếp tăng dần và khóa x, in ra chỉ số của x hoặc -1 nếu không tìm thấy.',
                    'language_id' => 54,
                    'language_name' => 'C++ (GCC 9.2.0)',
                    'status' => 'draft',
                ],
            ];

            foreach ($assignmentsData as $index => $item) {
                $course = $courses[$index % $courses->count()];
                Assignment::create([
                    'course_id' => $course->id,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'language_id' => $item['language_id'],
                    'language_name' => $item['language_name'],
                    'max_score' => 100,
                    'time_limit' => 2000,
                    'memory_limit' => 128000,
                    'max_submissions' => 10,
                    'start_time' => $now->copy()->subDays(7),
                    'end_time' => $item['status'] === 'closed'
                        ? $now->copy()->subDays(1)
                        : $now->copy()->addDays(14 + $index),
                    'status' => $item['status'],
                    'plagiarism_check' => $index % 2 === 0,
                ]);
            }
        }

        $assignments = Assignment::orderBy('id')->get();

        // 5. Bảng test_cases (10 bản ghi: 2 test case / bài cho 5 bài đầu gồm 1 mẫu + 1 ẩn)
        if (TestCase::count() === 0 && $assignments->count() >= 5) {
            $testCasesData = [
                // Bài 1: Tổng hai số
                ['assignment_idx' => 0, 'input' => "3 5\n", 'expected_output' => "8\n", 'score' => 50, 'is_sample' => true, 'order' => 1],
                ['assignment_idx' => 0, 'input' => "-10 25\n", 'expected_output' => "15\n", 'score' => 50, 'is_sample' => false, 'order' => 2],
                // Bài 2: Số nguyên tố
                ['assignment_idx' => 1, 'input' => "7\n", 'expected_output' => "YES\n", 'score' => 50, 'is_sample' => true, 'order' => 1],
                ['assignment_idx' => 1, 'input' => "12\n", 'expected_output' => "NO\n", 'score' => 50, 'is_sample' => false, 'order' => 2],
                // Bài 3: Đảo ngược chuỗi
                ['assignment_idx' => 2, 'input' => "codepass\n", 'expected_output' => "ssapedoc\n", 'score' => 50, 'is_sample' => true, 'order' => 1],
                ['assignment_idx' => 2, 'input' => "laravel\n", 'expected_output' => "levaral\n", 'score' => 50, 'is_sample' => false, 'order' => 2],
                // Bài 4: GCD
                ['assignment_idx' => 3, 'input' => "12 18\n", 'expected_output' => "6\n", 'score' => 50, 'is_sample' => true, 'order' => 1],
                ['assignment_idx' => 3, 'input' => "100 35\n", 'expected_output' => "5\n", 'score' => 50, 'is_sample' => false, 'order' => 2],
                // Bài 5: Sắp xếp mảng
                ['assignment_idx' => 4, 'input' => "4\n3 1 4 2\n", 'expected_output' => "1 2 3 4\n", 'score' => 50, 'is_sample' => true, 'order' => 1],
                ['assignment_idx' => 4, 'input' => "5\n9 -2 0 7 3\n", 'expected_output' => "-2 0 3 7 9\n", 'score' => 50, 'is_sample' => false, 'order' => 2],
            ];

            foreach ($testCasesData as $tc) {
                TestCase::create([
                    'assignment_id' => $assignments[$tc['assignment_idx']]->id,
                    'input' => $tc['input'],
                    'expected_output' => $tc['expected_output'],
                    'score' => $tc['score'],
                    'is_sample' => $tc['is_sample'],
                    'order' => $tc['order'],
                ]);
            }
        }

        // 6. Bảng submissions (10 bản ghi)
        if (Submission::count() === 0 && $assignments->count() >= 5) {
            $submissionsData = [
                [
                    'student_idx' => 0, 'assignment_idx' => 0, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "a, b = map(int, input().split())\nprint(a + b)\n",
                ],
                [
                    'student_idx' => 1, 'assignment_idx' => 0, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "nums = list(map(int, input().split()))\nprint(sum(nums))\n",
                ],
                [
                    'student_idx' => 2, 'assignment_idx' => 0, 'total_score' => 50, 'passed_count' => 1, 'total_count' => 2, 'overall_status' => 'partial',
                    'source_code' => "a, b = map(int, input().split())\nprint(abs(a) + abs(b))\n",
                ],
                [
                    'student_idx' => 3, 'assignment_idx' => 0, 'total_score' => 0, 'passed_count' => 0, 'total_count' => 2, 'overall_status' => 'wrong_answer',
                    'source_code' => "a, b = map(int, input().split())\nprint(a - b)\n",
                ],
                [
                    'student_idx' => 0, 'assignment_idx' => 1, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "#include <iostream>\nusing namespace std;\nint main(){int n;cin>>n;if(n<2){cout<<\"NO\";return 0;}for(int i=2;i*i<=n;i++)if(n%i==0){cout<<\"NO\";return 0;}cout<<\"YES\";}\n",
                ],
                [
                    'student_idx' => 1, 'assignment_idx' => 1, 'total_score' => 50, 'passed_count' => 1, 'total_count' => 2, 'overall_status' => 'partial',
                    'source_code' => "#include <iostream>\nusing namespace std;\nint main(){int n;cin>>n;cout<<(n%2!=0?\"YES\":\"NO\");}\n",
                ],
                [
                    'student_idx' => 4, 'assignment_idx' => 1, 'total_score' => 0, 'passed_count' => 0, 'total_count' => 2, 'overall_status' => 'error',
                    'source_code' => "#include <iostream>\nint main(){ cout << \"YES\" }\n",
                ],
                [
                    'student_idx' => 2, 'assignment_idx' => 2, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "s = input().strip()\nprint(s[::-1])\n",
                ],
                [
                    'student_idx' => 3, 'assignment_idx' => 3, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "#include <iostream>\n#include <numeric>\nusing namespace std;\nint main(){int a,b;cin>>a>>b;cout<<gcd(a,b);}\n",
                ],
                [
                    'student_idx' => 5, 'assignment_idx' => 4, 'total_score' => 100, 'passed_count' => 2, 'total_count' => 2, 'overall_status' => 'accepted',
                    'source_code' => "import java.util.*;\npublic class Main{public static void main(String[] a){Scanner s=new Scanner(System.in);int n=s.nextInt();int[] arr=new int[n];for(int i=0;i<n;i++)arr[i]=s.nextInt();Arrays.sort(arr);for(int i=0;i<n;i++)System.out.print((i>0?\" \":\"\")+arr[i]);}}\n",
                ],
            ];

            foreach ($submissionsData as $idx => $sub) {
                $assignment = $assignments[$sub['assignment_idx']];
                $student = $students[$sub['student_idx'] % $students->count()];

                Submission::create([
                    'user_id' => $student->id,
                    'assignment_id' => $assignment->id,
                    'source_code' => $sub['source_code'],
                    'language_id' => $assignment->language_id,
                    'total_score' => $sub['total_score'],
                    'passed_count' => $sub['passed_count'],
                    'total_count' => $sub['total_count'],
                    'overall_status' => $sub['overall_status'],
                    'submitted_at' => $now->copy()->subHours(24 - $idx * 2),
                ]);
            }
        }

        // 7. Bảng submission_results (10 bản ghi: khớp 1 kết quả mẫu cho mỗi submission)
        if (SubmissionResult::count() === 0) {
            $submissions = Submission::orderBy('id')->take(10)->get();
            $testCasesByAssignment = TestCase::orderBy('order')->get()->groupBy('assignment_id');

            foreach ($submissions as $idx => $submission) {
                $tcs = $testCasesByAssignment->get($submission->assignment_id);
                if (!$tcs || $tcs->isEmpty()) {
                    continue;
                }

                // Chọn test case mẫu hoặc ẩn luân phiên để kiểm thử cả 2 trường hợp
                $testCase = $tcs[$idx % $tcs->count()];

                $isAccepted = $submission->overall_status === 'accepted'
                    || ($submission->overall_status === 'partial' && $testCase->is_sample);
                $isError = $submission->overall_status === 'error';

                SubmissionResult::create([
                    'submission_id' => $submission->id,
                    'test_case_id' => $testCase->id,
                    'judge0_token' => (string) Str::uuid(),
                    'stdout' => $isAccepted ? $testCase->expected_output : ($isError ? null : "0\n"),
                    'stderr' => $isError ? "error: 'cout' was not declared in this scope" : null,
                    'compile_output' => $isError ? "Main.cpp:2:13: error: 'cout' was not declared in this scope" : null,
                    'message' => $isError ? 'Compilation Error' : null,
                    'time' => $isError ? null : round(0.012 + ($idx * 0.005), 3),
                    'memory' => $isError ? null : (3200 + $idx * 128),
                    'status_id' => $isAccepted ? 3 : ($isError ? 6 : 4),
                    'status_description' => $isAccepted ? 'Accepted' : ($isError ? 'Compilation Error' : 'Wrong Answer'),
                    'score' => $isAccepted ? $testCase->score : 0,
                    'passed' => $isAccepted,
                ]);
            }
        }

        // 8. Bảng system_settings (10 bản ghi: 8 cấu hình Judge0 + 2 cấu hình hệ thống)
        if (SystemSetting::count() === 0) {
            $settings = [];
            foreach (SystemSetting::judge0Definitions() as $key => $meta) {
                $rawValue = $meta['default'];
                if ($meta['type'] === 'boolean') {
                    $rawValue = $rawValue ? 'true' : 'false';
                } elseif ($rawValue !== null) {
                    $rawValue = (string) $rawValue;
                }

                $settings[] = [
                    'key' => $key,
                    'value' => $rawValue,
                    'type' => $meta['type'],
                    'description' => $meta['description'],
                ];
            }

            $settings[] = [
                'key' => 'site_name',
                'value' => 'CodePass - Hệ thống chấm bài lập trình tự động',
                'type' => 'string',
                'description' => 'Tên hiển thị của hệ thống CodePass',
            ];
            $settings[] = [
                'key' => 'max_upload_size_mb',
                'value' => '5',
                'type' => 'integer',
                'description' => 'Dung lượng tệp tải lên tối đa (MB)',
            ];

            foreach ($settings as $setting) {
                SystemSetting::create($setting);
            }
        }
    }
}
