<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Quản trị viên',
                'description' => 'Quản trị toàn bộ hệ thống CodePass',
            ],
            [
                'name' => 'lecturer',
                'display_name' => 'Giảng viên',
                'description' => 'Quản lý khóa học, lớp học phần, bài tập và theo dõi sinh viên',
            ],
            [
                'name' => 'student',
                'display_name' => 'Sinh viên',
                'description' => 'Tham gia lớp học, làm bài và nộp code đánh giá tự động',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
