<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'institution.view',
            'institution.manage',
            'programs.manage',
            'facilities.view',
            'facilities.manage',
            'facilities.book',
            'facilities.approve_booking',
            'cms.manage',
            'inquiries.manage',
            'users.manage',
            'audit.view',
            'private_documents.manage_official',
            // Fase 2: Modul C & D
            'ppdb.view',
            'ppdb.create_offline',
            'ppdb.verify',
            'ppdb.convert',
            'ppdb.manage_waves',
            'students.view',
            'students.view_sensitive_nik',
            'students.manage',
            'students.mutate_status',
            'tutors.view',
            'tutors.view_sensitive',
            'tutors.manage',
            'tutors.assign',
            'study_groups.view',
            'study_groups.manage',
            // Fase 3: Modul E (Akademik, Kurikulum Merdeka, SKK, Jadwal, Presensi & Modul)
            'academic_periods.manage',
            'curriculum.view',
            'curriculum.manage',
            'schedules.view',
            'schedules.manage',
            'attendance.monitor',
            // Fase 4: Modul F (Penilaian, e-Rapor, UPK & Kelulusan)
            'assessments.view',
            'assessments.manage',
            'erapor.view',
            'erapor.publish',
            'upk.manage',
            'graduation.manage',
            // Fase 5: Modul G (Keuangan ISAK 335, Tagihan, Beasiswa & BOP Kesetaraan)
            'finance.view',
            'finance.manage',
            'scholarships.view',
            'scholarships.manage',
            'scholarships.approve',
            'bop.view',
            'bop.manage',
            // Fase 6: Modul H & I (Persuratan, Alumni/Tracer Study & Pusat Ekspor Dapodik/BAN-PDM)
            'letters.view',
            'letters.manage',
            'alumni.view',
            'alumni.manage',
            'exports.view',
            'exports.dapodik',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            UserRole::KetuaPkbm->value => $permissions,
            UserRole::OperatorDapodik->value => [
                'institution.view',
                'institution.manage',
                'programs.manage',
                'facilities.view',
                'facilities.manage',
                'facilities.book',
                'facilities.approve_booking',
                'ppdb.view',
                'ppdb.create_offline',
                'ppdb.verify',
                'ppdb.convert',
                'ppdb.manage_waves',
                'students.view',
                'students.view_sensitive_nik',
                'students.manage',
                'students.mutate_status',
                'tutors.view',
                'tutors.view_sensitive',
                'tutors.manage',
                'tutors.assign',
                'study_groups.view',
                'study_groups.manage',
                'academic_periods.manage',
                'curriculum.view',
                'curriculum.manage',
                'schedules.view',
                'schedules.manage',
                'attendance.monitor',
                'assessments.view',
                'assessments.manage',
                'erapor.view',
                'erapor.publish',
                'upk.manage',
                'graduation.manage',
                'scholarships.view',
                'scholarships.manage',
                'letters.view',
                'letters.manage',
                'alumni.view',
                'alumni.manage',
                'exports.view',
                'exports.dapodik',
            ],
            UserRole::Bendahara->value => [
                'institution.view',
                'facilities.view',
                'ppdb.view',
                'students.view',
                'tutors.view',
                'tutors.view_sensitive',
                'study_groups.view',
                'curriculum.view',
                'schedules.view',
                'attendance.monitor',
                'erapor.view',
                'finance.view',
                'finance.manage',
                'scholarships.view',
                'scholarships.manage',
                'bop.view',
                'bop.manage',
                'exports.view',
            ],
            UserRole::StafTu->value => [
                'institution.view',
                'facilities.view',
                'facilities.manage',
                'facilities.book',
                'facilities.approve_booking',
                'inquiries.manage',
                'ppdb.view',
                'ppdb.create_offline',
                'ppdb.verify',
                'students.view',
                'tutors.view',
                'study_groups.view',
                'curriculum.view',
                'schedules.view',
                'schedules.manage',
                'attendance.monitor',
                'assessments.view',
                'erapor.view',
                'letters.view',
                'letters.manage',
                'alumni.view',
                'exports.view',
            ],
            UserRole::AdminCms->value => [
                'institution.view',
                'programs.manage',
                'cms.manage',
                'inquiries.manage',
                'alumni.view',
                'alumni.manage',
            ],
            UserRole::Tutor->value => [
                'facilities.book',
            ],
            UserRole::WargaBelajar->value => [],
            UserRole::WaliWb->value => [],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($perms);
        }

        $demoUsers = [
            [
                'name' => 'Drs. Hendra Wijaya, M.Pd.',
                'username' => 'ketua.pkbm',
                'email' => 'ketua@karsabelajar.id',
                'phone' => '081220010001',
                'role' => UserRole::KetuaPkbm->value,
            ],
            [
                'name' => 'Rina Kartikasari, S.Kom.',
                'username' => 'operator.dapodik',
                'email' => 'operator@karsabelajar.id',
                'phone' => '081220010002',
                'role' => UserRole::OperatorDapodik->value,
            ],
            [
                'name' => 'Dewi Anggraeni, S.E.',
                'username' => 'bendahara.pkbm',
                'email' => 'bendahara@karsabelajar.id',
                'phone' => '081220010003',
                'role' => UserRole::Bendahara->value,
            ],
            [
                'name' => 'Agus Setiawan',
                'username' => 'staf.tu',
                'email' => 'tu@karsabelajar.id',
                'phone' => '081220010004',
                'role' => UserRole::StafTu->value,
            ],
            [
                'name' => 'Nadia Permatasari, S.I.Kom.',
                'username' => 'admin.cms',
                'email' => 'cms@karsabelajar.id',
                'phone' => '081220010005',
                'role' => UserRole::AdminCms->value,
            ],
            [
                'name' => 'Budi Santoso, S.Pd.',
                'username' => 'tutor.budi',
                'email' => 'tutor@karsabelajar.id',
                'phone' => '081220010006',
                'role' => UserRole::Tutor->value,
            ],
            [
                'name' => 'Rizky Pratama',
                'username' => '202603001',
                'email' => 'wb@karsabelajar.id',
                'phone' => '081220010007',
                'role' => UserRole::WargaBelajar->value,
            ],
            [
                'name' => 'Rahmat Hidayat',
                'username' => 'wali.rahmat',
                'email' => 'wali@karsabelajar.id',
                'phone' => '081220010008',
                'role' => UserRole::WaliWb->value,
            ],
        ];

        $defaultPassword = Hash::make('Password123!');

        foreach ($demoUsers as $item) {
            $user = User::query()->updateOrCreate(
                ['username' => $item['username']],
                [
                    'name' => $item['name'],
                    'email' => $item['email'],
                    'phone' => $item['phone'],
                    'password' => $defaultPassword,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$item['role']]);
        }
    }
}
