<?php

namespace App\Actions\Academic;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;

class ActivateAcademicPeriodAction
{
    public function activateYear(AcademicYear $year): AcademicYear
    {
        return DB::transaction(function () use ($year): AcademicYear {
            AcademicYear::query()
                ->where('id', '!=', $year->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $year->update(['is_active' => true]);

            return $year->fresh();
        });
    }

    public function activateSemester(Semester $semester): Semester
    {
        return DB::transaction(function () use ($semester): Semester {
            Semester::query()
                ->where('id', '!=', $semester->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $semester->update(['is_active' => true]);

            AcademicYear::query()
                ->where('id', '!=', $semester->academic_year_id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            AcademicYear::query()
                ->where('id', $semester->academic_year_id)
                ->update(['is_active' => true]);

            return $semester->fresh();
        });
    }
}
