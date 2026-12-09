<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();
        $lecturerRole = Role::where('name', 'lecturer')->first();
        $studentRole = Role::where('name', 'student')->first();

        // 1. Admin
        User::firstOrCreate(
            ['email' => 'admin@codepass.vn'],
            [
                'role_id' => $adminRole->id,
                'name' => 'System Admin',
                'password' => Hash::make('123456'),
                'student_id' => null,
            ]
        );

        // 2. Giảng viên
        $lecturers = [
            [
                'name' => 'TS. Nguyễn Văn An',
                'email' => 'nguyenvanan@codepass.vn',
            ],
            [
                'name' => 'ThS. Trần Thị Bình',
                'email' => 'tranthibinh@codepass.vn',
            ],
        ];

        foreach ($lecturers as $lec) {
            User::firstOrCreate(
                ['email' => $lec['email']],
                [
                    'role_id' => $lecturerRole->id,
                    'name' => $lec['name'],
                    'password' => Hash::make('123456'),
                    'student_id' => null,
                ]
            );
        }

        // 3. Sinh viên mẫu
        $students = [
            ['name' => 'Lê Hoàng Nam', 'student_id' => 'SV2026001', 'email' => 'nam.lh@codepass.vn'],
            ['name' => 'Phạm Minh Tuấn', 'student_id' => 'SV2026002', 'email' => 'tuan.pm@codepass.vn'],
            ['name' => 'Vũ Thị Mai', 'student_id' => 'SV2026003', 'email' => 'mai.vt@codepass.vn'],
            ['name' => 'Đặng Quốc Huy', 'student_id' => 'SV2026004', 'email' => 'huy.dq@codepass.vn'],
            ['name' => 'Hoàng Thùy Linh', 'student_id' => 'SV2026005', 'email' => 'linh.ht@codepass.vn'],
        ];

        foreach ($students as $stu) {
            User::firstOrCreate(
                ['email' => $stu['email']],
                [
                    'role_id' => $studentRole->id,
                    'name' => $stu['name'],
                    'password' => Hash::make('123456'),
                    'student_id' => $stu['student_id'],
                ]
            );
        }
    }
}
