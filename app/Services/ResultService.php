<?php

namespace App\Services;

use App\Models\ExamResult;
use App\Models\Examination;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class ResultService
{
    public function generate(Examination $examination): int
    {
        $subjects = $examination->subjects()->get();
        $classIds = $subjects->pluck('school_class_id')->unique();
        $generated = 0;

        DB::transaction(function () use ($examination, $subjects, $classIds, &$generated) {
            foreach ($classIds as $classId) {
                $classSubjects = $subjects->where('school_class_id', $classId);
                $students = Student::query()
                    ->where('school_class_id', $classId)
                    ->where('status', 'active')
                    ->get();

                $rows = [];

                foreach ($students as $student) {
                    $total = 0;
                    $obtained = 0;

                    foreach ($classSubjects as $examSubject) {
                        $total += (float) $examSubject->total_marks;
                        $mark = Mark::query()
                            ->where('examination_subject_id', $examSubject->id)
                            ->where('student_id', $student->id)
                            ->first();

                        if ($mark && ! $mark->is_absent) {
                            $obtained += (float) $mark->obtained_marks;
                        }
                    }

                    $percentage = $total > 0 ? round(($obtained / $total) * 100, 2) : 0;
                    $grade = Grade::forPercentage($percentage);

                    $rows[] = [
                        'student' => $student,
                        'total' => $total,
                        'obtained' => $obtained,
                        'percentage' => $percentage,
                        'grade' => $grade?->name,
                    ];
                }

                usort($rows, fn ($a, $b) => $b['percentage'] <=> $a['percentage']);

                $position = 0;
                $lastPercentage = null;
                $rank = 0;

                foreach ($rows as $row) {
                    $rank++;
                    if ($lastPercentage === null || $row['percentage'] < $lastPercentage) {
                        $position = $rank;
                        $lastPercentage = $row['percentage'];
                    }

                    ExamResult::query()->updateOrCreate(
                        [
                            'examination_id' => $examination->id,
                            'student_id' => $row['student']->id,
                        ],
                        [
                            'total_marks' => $row['total'],
                            'obtained_marks' => $row['obtained'],
                            'percentage' => $row['percentage'],
                            'grade' => $row['grade'],
                            'position' => $position,
                            'status' => 'generated',
                        ]
                    );
                    $generated++;
                }
            }
        });

        return $generated;
    }
}
