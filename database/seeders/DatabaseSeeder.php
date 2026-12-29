<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            InstitutionAndFacilitySeeder::class,
            AcademicMasterAndPeopleSeeder::class,
            PpdbAndAcademicPlacementSeeder::class,
            AcademicCurriculumScheduleAndModuleSeeder::class,
            AssessmentEraporAndGraduationSeeder::class,
            FinanceBopAndScholarshipSeeder::class,
            CmsAndPublicContentSeeder::class,
            LettersAlumniAndTracerSeeder::class,
        ]);
    }
}
