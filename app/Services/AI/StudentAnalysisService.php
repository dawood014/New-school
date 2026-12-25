<?php

namespace App\Services\AI;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\Mark;
use App\Models\Student;
use Illuminate\Support\Collection;

class StudentAnalysisService
{
    public function __construct(private OpenAIService $openai)
    {
    }

    public function analyze(Student $student): array
    {
        $marks = Mark::query()
            ->with(['examinationSubject.subject', 'examinationSubject.examination'])
            ->where('student_id', $student->id)
            ->get();

        $subjects = $marks->groupBy(fn (Mark $mark) => $mark->examinationSubject?->subject?->name ?? 'Unknown')
            ->map(function (Collection $rows) {
                $percentages = $rows->map(function (Mark $mark) {
                    $total = (float) ($mark->examinationSubject?->total_marks ?: 0);
                    if ($mark->is_absent || $total <= 0) {
                        return 0;
                    }

                    return round(((float) $mark->obtained_marks / $total) * 100, 2);
                });

                return [
                    'average' => round($percentages->avg() ?: 0, 2),
                    'latest' => $percentages->last() ?: 0,
                    'attempts' => $rows->count(),
                ];
            });

        $results = ExamResult::query()
            ->with('examination')
            ->where('student_id', $student->id)
            ->orderBy('id')
            ->get();

        $attendanceRows = Attendance::query()
            ->where('student_id', $student->id)
            ->orderByDesc('attendance_date')
            ->get();
        $attendanceTotal = $attendanceRows->count();
        $attendancePresent = $attendanceRows->whereIn('status', ['present', 'late'])->count();

        $weak = $subjects->filter(fn ($row) => $row['average'] < 50)->keys()->values();
        $strong = $subjects->filter(fn ($row) => $row['average'] >= 75)->keys()->values();
        $needsSupport = $results->contains(fn (ExamResult $result) => (float) $result->percentage < 50)
            || $weak->isNotEmpty();

        $trend = 'insufficient_data';
        if ($results->count() >= 2) {
            $trend = (float) $results->last()->percentage >= (float) $results[$results->count() - 2]->percentage
                ? 'improving'
                : 'declining';
        }

        $analysis = [
            'student' => $student->fullName(),
            'subjects' => $subjects,
            'results' => $results->map(fn (ExamResult $result) => [
                'exam' => $result->examination?->name,
                'percentage' => (float) $result->percentage,
                'grade' => $result->grade,
                'status' => $result->status,
            ]),
            'attendance' => [
                'total' => $attendanceTotal,
                'present' => $attendanceRows->where('status', 'present')->count(),
                'absent' => $attendanceRows->where('status', 'absent')->count(),
                'late' => $attendanceRows->where('status', 'late')->count(),
                'leave' => $attendanceRows->where('status', 'leave')->count(),
                'percentage' => $attendanceTotal > 0 ? round(($attendancePresent / $attendanceTotal) * 100, 2) : 0,
                'recent' => $attendanceRows->take(8)->map(fn (Attendance $row) => [
                    'date' => optional($row->attendance_date)->format('d M Y'),
                    'status' => $row->status,
                    'remarks' => $row->remarks,
                ])->values(),
            ],
            'weak_subjects' => $weak,
            'strong_subjects' => $strong,
            'needs_support' => $needsSupport,
            'trend' => $trend,
            'recommendations' => $this->ruleRecommendations($weak, $strong, $trend),
            'source' => 'database',
        ];

        if ($this->openai->isConfigured() && $subjects->isNotEmpty()) {
            try {
                $ai = $this->openai->chat([
                    [
                        'role' => 'system',
                        'content' => 'You are an academic analyst. Use only the provided JSON figures. Do not invent marks. Return JSON with keys summary, recommendations (array of strings).',
                    ],
                    ['role' => 'user', 'content' => json_encode($analysis)],
                ], 'student_analysis', auth()->id(), true);

                if (! empty($ai['json']['recommendations'])) {
                    $analysis['recommendations'] = $ai['json']['recommendations'];
                    $analysis['summary'] = $ai['json']['summary'] ?? null;
                    $analysis['source'] = 'database+openai';
                }
            } catch (\Throwable) {
                $analysis['summary'] = 'Additional recommendations are unavailable. The figures below are calculated from stored examination marks.';
            }
        }

        return $analysis;
    }

    public function supportList(?Collection $studentIds = null): Collection
    {
        return Student::query()
            ->where('status', 'active')
            ->when($studentIds, fn ($query) => $query->whereIn('id', $studentIds))
            ->with('schoolClass')
            ->get()
            ->map(function (Student $student) {
                $latest = ExamResult::query()->where('student_id', $student->id)->latest('id')->first();

                return [
                    'student' => $student,
                    'percentage' => $latest?->percentage,
                    'needs_support' => $latest && (float) $latest->percentage < 50,
                ];
            })
            ->filter(fn ($row) => $row['needs_support'])
            ->values();
    }

    private function ruleRecommendations(Collection $weak, Collection $strong, string $trend): array
    {
        $items = [];
        foreach ($weak as $subject) {
            $items[] = $subject.' requires additional attention and regular practice.';
        }
        foreach ($strong as $subject) {
            $items[] = $subject.' is currently a strong subject.';
        }
        if ($trend === 'declining') {
            $items[] = 'Recent examination performance has declined. Schedule a teacher review.';
        }
        if ($items === []) {
            $items[] = 'No weak subject was identified from the stored marks. Continue regular revision.';
        }

        return $items;
    }
}
