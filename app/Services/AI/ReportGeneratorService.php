<?php

namespace App\Services\AI;

use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\GeneratedReport;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;

class ReportGeneratorService
{
    public function __construct(
        private OpenAIService $openai,
        private StudentAnalysisService $analysis,
    ) {
    }

    public function generate(string $type, array $filters): GeneratedReport
    {
        $payload = match ($type) {
            'student' => $this->studentReport($filters),
            'teacher' => $this->teacherReport($filters),
            'attendance' => $this->attendanceReport($filters),
            'fee' => $this->feeReport($filters),
            default => $this->managementReport($filters),
        };

        $summary = $this->summarize($type, $payload);

        return GeneratedReport::query()->create([
            'user_id' => auth()->id(),
            'type' => $type,
            'title' => $payload['title'],
            'filters' => $filters,
            'payload' => $payload,
            'summary' => $summary,
        ]);
    }

    private function studentReport(array $filters): array
    {
        $student = Student::query()->with(['schoolClass', 'section', 'parentGuardian'])->findOrFail($filters['student_id']);
        $analysis = $this->analysis->analyze($student);
        $attendance = Attendance::query()->where('student_id', $student->id);
        $this->applyDateRange($attendance, $filters);

        return [
            'title' => 'Student progress report: '.$student->fullName(),
            'student' => $student->fullName(),
            'class' => $student->schoolClass?->name,
            'attendance' => [
                'present' => (clone $attendance)->where('status', 'present')->count(),
                'absent' => (clone $attendance)->where('status', 'absent')->count(),
                'late' => (clone $attendance)->where('status', 'late')->count(),
                'leave' => (clone $attendance)->where('status', 'leave')->count(),
            ],
            'section' => $student->section?->name,
            'analysis' => json_decode(json_encode($analysis), true),
        ];
    }

    private function teacherReport(array $filters): array
    {
        $teacher = Teacher::query()->with(['classSections.schoolClass', 'classSections.section'])->findOrFail($filters['teacher_id']);
        $attendance = StaffAttendance::query()->where('teacher_id', $teacher->id);
        $this->applyDateRange($attendance, $filters, 'attendance_date');
        $classIds = $teacher->classSections->pluck('school_class_id');
        $avg = ExamResult::query()
            ->whereHas('student', fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->avg('percentage');

        return [
            'title' => 'Teacher performance report: '.$teacher->fullName(),
            'teacher' => $teacher->fullName(),
            'classes' => $teacher->classSections->map(fn ($row) => trim(($row->schoolClass?->name ?? '').' '.($row->section?->name ?? '')))->values()->all(),
            'attendance' => [
                'present' => (clone $attendance)->where('status', 'present')->count(),
                'absent' => (clone $attendance)->where('status', 'absent')->count(),
            ],
            'class_average_percentage' => $avg ? round((float) $avg, 2) : null,
        ];
    }

    private function attendanceReport(array $filters): array
    {
        $query = Attendance::query()->with('student.schoolClass');
        $this->applyDateRange($query, $filters);
        if (! empty($filters['class_id'])) {
            $query->where('school_class_id', $filters['class_id']);
        }

        $rows = $query->get();

        return [
            'title' => 'Attendance report',
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'totals' => [
                'present' => $rows->where('status', 'present')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
                'late' => $rows->where('status', 'late')->count(),
                'leave' => $rows->where('status', 'leave')->count(),
            ],
            'by_class' => $rows->groupBy(fn ($row) => $row->student?->schoolClass?->name ?? 'Unknown')
                ->map(fn ($group) => [
                    'present' => $group->where('status', 'present')->count(),
                    'absent' => $group->where('status', 'absent')->count(),
                    'total' => $group->count(),
                ])
                ->all(),
        ];
    }

    private function feeReport(array $filters): array
    {
        $query = FeeInvoice::query()->with('student.schoolClass');
        $this->applyDateRange($query, $filters, 'issue_date');
        if (! empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }
        if (! empty($filters['class_id'])) {
            $query->whereHas('student', fn ($student) => $student->where('school_class_id', $filters['class_id']));
        }

        $invoices = $query->latest()->get();

        return [
            'title' => 'Fee report',
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'totals' => [
                'invoiced' => (float) $invoices->sum('total_amount'),
                'paid' => (float) $invoices->sum('paid_amount'),
                'outstanding' => (float) $invoices->sum(fn (FeeInvoice $invoice) => $invoice->balance()),
            ],
            'invoices' => $invoices->map(fn (FeeInvoice $invoice) => [
                'invoice_no' => $invoice->invoice_no,
                'student' => $invoice->student?->fullName(),
                'class' => $invoice->student?->schoolClass?->name,
                'total' => (float) $invoice->total_amount,
                'paid' => (float) $invoice->paid_amount,
                'balance' => (float) $invoice->balance(),
                'status' => $invoice->status,
            ])->all(),
        ];
    }

    private function managementReport(array $filters): array
    {
        $payments = FeeInvoice::query();
        $this->applyDateRange($payments, $filters, 'issue_date');

        return [
            'title' => 'School management report',
            'students' => Student::query()->where('status', 'active')->count(),
            'teachers' => Teacher::query()->where('status', 'active')->count(),
            'classes' => SchoolClass::query()->count(),
            'attendance_present' => Attendance::query()->where('status', 'present')->count(),
            'fee_collected' => (float) FeeInvoice::query()->sum('paid_amount'),
            'fee_outstanding' => (float) FeeInvoice::query()->selectRaw('COALESCE(SUM(total_amount - paid_amount),0) as pending')->value('pending'),
            'average_exam_percentage' => round((float) ExamResult::query()->avg('percentage'), 2),
        ];
    }

    private function summarize(string $type, array $payload): string
    {
        $fallback = $this->readableSummary($type, $payload);

        if (! $this->openai->isConfigured()) {
            return $fallback;
        }

        try {
            $result = $this->openai->chat([
                ['role' => 'system', 'content' => 'Summarize this school report using only the provided data. Do not invent numbers. Write 2 to 4 short sentences.'],
                ['role' => 'user', 'content' => json_encode(['type' => $type, 'payload' => $payload])],
            ], 'report_'.$type);

            return $result['content'] ?: $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function readableSummary(string $type, array $payload): string
    {
        return match ($type) {
            'student' => ($payload['student'] ?? 'The student').' is in '.($payload['class'] ?? 'the assigned class')
                .'. Attendance recorded: '.($payload['attendance']['present'] ?? 0).' present, '
                .($payload['attendance']['absent'] ?? 0).' absent. '
                .'Weak subjects: '.(empty($payload['analysis']['weak_subjects']) ? 'none identified' : implode(', ', $payload['analysis']['weak_subjects'])).'.',
            'teacher' => ($payload['teacher'] ?? 'The teacher').' is assigned to '
                .(empty($payload['classes']) ? 'no class sections' : implode(', ', $payload['classes']))
                .'. Staff attendance: '.($payload['attendance']['present'] ?? 0).' present, '
                .($payload['attendance']['absent'] ?? 0).' absent. Class average: '
                .($payload['class_average_percentage'] ?? 'not available').(isset($payload['class_average_percentage']) ? '%' : '').'.',
            'attendance' => 'Attendance totals: '.($payload['totals']['present'] ?? 0).' present, '
                .($payload['totals']['absent'] ?? 0).' absent, '.($payload['totals']['late'] ?? 0).' late, '
                .($payload['totals']['leave'] ?? 0).' leave.',
            'fee' => 'Fee report totals: invoiced '.number_format((float) ($payload['totals']['invoiced'] ?? 0), 2)
                .', collected '.number_format((float) ($payload['totals']['paid'] ?? 0), 2)
                .', outstanding '.number_format((float) ($payload['totals']['outstanding'] ?? 0), 2).'.',
            default => 'The school currently has '.($payload['students'] ?? 0).' active students and '
                .($payload['teachers'] ?? 0).' active teachers. Fees collected: '
                .number_format((float) ($payload['fee_collected'] ?? 0), 2).'. Outstanding fees: '
                .number_format((float) ($payload['fee_outstanding'] ?? 0), 2).'. Average examination percentage: '
                .($payload['average_exam_percentage'] ?? 0).'%.',
        };
    }

    private function applyDateRange($query, array $filters, string $column = 'attendance_date'): void
    {
        if (! empty($filters['from'])) {
            $query->whereDate($column, '>=', Carbon::parse($filters['from'])->toDateString());
        }
        if (! empty($filters['to'])) {
            $query->whereDate($column, '<=', Carbon::parse($filters['to'])->toDateString());
        }
    }
}
