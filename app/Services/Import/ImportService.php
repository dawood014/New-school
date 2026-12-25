<?php

namespace App\Services\Import;

use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ClassSection;
use App\Models\FeeInvoice;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\ParentGuardian;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\FeeService;
use App\Services\TimetableService;
use App\Support\QuestionImportMapper;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportService
{
    public function __construct(
        private SpreadsheetService $spreadsheets,
        private FeeService $fees,
        private TimetableService $timetable,
    ) {
    }

    public function createPreview(string $module, UploadedFile $file, User $user, string $strategy): ImportBatch
    {
        ModuleCatalog::authorize($user, $module);

        $path = $file->store('imports');
        $rows = $this->spreadsheets->read(Storage::path($path));

        $batch = ImportBatch::query()->create([
            'module' => $module,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'uploaded_by' => $user->id,
            'duplicate_strategy' => $strategy,
            'status' => 'preview',
            'confirm_token' => Str::random(40),
        ]);

        $seen = [];
        foreach ($rows as $row) {
            $payload = in_array($module, ['questions', 'question_bank'], true)
                ? QuestionImportMapper::normalize($row['payload'])
                : $row['payload'];
            $result = $this->validateRow($module, $payload, $seen, $strategy);
            ImportRow::query()->create([
                'import_batch_id' => $batch->id,
                'row_number' => $row['row_number'],
                'payload' => $payload,
                'status' => $result['status'],
                'action' => $result['action'],
                'errors' => $result['errors'],
            ]);
            if (! empty($result['key'])) {
                $seen[$result['key']] = true;
            }
        }

        $this->refreshCounts($batch);
        ActivityLog::record('import.previewed', 'Previewed '.$module.' import '.$batch->original_filename);

        return $batch->fresh('rows');
    }

    public function confirm(ImportBatch $batch, string $strategy, string $token): ImportBatch
    {
        abort_unless(hash_equals((string) $batch->confirm_token, $token), 403);
        abort_unless($batch->status === 'preview', 422);

        if ($strategy === 'stop' && ($batch->invalid_rows > 0 || $batch->duplicate_rows > 0)) {
            $batch->update([
                'duplicate_strategy' => $strategy,
                'notes' => 'Import stopped because invalid or duplicate rows were found.',
            ]);

            return $batch->fresh();
        }

        $batch->update([
            'duplicate_strategy' => $strategy,
            'status' => $batch->total_rows > 150 ? 'queued' : 'processing',
            'confirmed_at' => now(),
            'confirm_token' => null,
            'notes' => null,
        ]);

        ActivityLog::record('import.confirmed', 'Confirmed '.$batch->module.' import #'.$batch->id);

        return $batch->fresh();
    }

    public function process(ImportBatch $batch): void
    {
        $batch->update(['status' => 'processing']);

        $batch->rows()
            ->whereIn('status', ['valid', 'duplicate'])
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($batch) {
                foreach ($rows as $row) {
                    $this->processRow($batch, $row);
                    $batch->increment('processed_rows');
                }
            });

        $batch->refresh();
        $batch->update([
            'status' => 'completed',
            'completed_at' => now(),
            'successful_rows' => $batch->rows()->where('status', 'imported')->count(),
            'failed_rows' => $batch->rows()->whereIn('status', ['failed', 'invalid'])->count(),
        ]);

        ActivityLog::record('import.completed', 'Completed '.$batch->module.' import #'.$batch->id);
    }

    public function refreshCounts(ImportBatch $batch): void
    {
        $batch->update([
            'total_rows' => $batch->rows()->count(),
            'valid_rows' => $batch->rows()->where('status', 'valid')->count(),
            'invalid_rows' => $batch->rows()->where('status', 'invalid')->count(),
            'duplicate_rows' => $batch->rows()->where('status', 'duplicate')->count(),
        ]);
    }

    private function processRow(ImportBatch $batch, ImportRow $row): void
    {
        if ($row->status === 'duplicate' && $batch->duplicate_strategy === 'skip') {
            $row->update(['status' => 'skipped', 'action' => 'skip']);

            return;
        }

        if ($row->status === 'invalid') {
            return;
        }

        try {
            DB::transaction(function () use ($batch, $row) {
                $this->importRow($batch->module, $row->payload, $batch->duplicate_strategy === 'update' && $row->status === 'duplicate');
            });
            $row->update(['status' => 'imported', 'action' => $row->status === 'duplicate' ? 'update' : 'create']);
        } catch (\Throwable $e) {
            $row->update([
                'status' => 'failed',
                'errors' => [['field' => 'row', 'message' => $e->getMessage()]],
            ]);
        }
    }

    private function validateRow(string $module, array $payload, array $seen, string $strategy): array
    {
        $definition = ModuleCatalog::get($module);
        $errors = [];

        foreach ($definition['required'] as $field) {
            if ($this->value($payload, $field) === '') {
                $errors[] = ['field' => $field, 'message' => 'Missing required information'];
            }
        }

        $duplicate = false;
        $key = null;

        try {
            [$errors, $duplicate, $key] = $this->moduleValidation($module, $payload, $errors, $seen);
        } catch (\Throwable $e) {
            $errors[] = ['field' => 'row', 'message' => $e->getMessage()];
        }

        if ($errors !== []) {
            return ['status' => 'invalid', 'action' => 'reject', 'errors' => $errors, 'key' => $key];
        }

        if ($duplicate) {
            return [
                'status' => 'duplicate',
                'action' => $strategy === 'update' ? 'update' : ($strategy === 'stop' ? 'stop' : 'skip'),
                'errors' => [['field' => 'duplicate', 'message' => 'Duplicate record']],
                'key' => $key,
            ];
        }

        return ['status' => 'valid', 'action' => 'create', 'errors' => [], 'key' => $key];
    }

    private function moduleValidation(string $module, array $payload, array $errors, array $seen): array
    {
        $duplicate = false;
        $key = null;

        if (in_array($module, ['students'], true)) {
            if ($this->value($payload, 'first_name') === '' && $this->value($payload, 'student_name') === '') {
                $errors[] = ['field' => 'student_name', 'message' => 'Student name is required'];
            }
            $class = $this->findClass($this->value($payload, 'class'));
            $section = $this->findSection($this->value($payload, 'section'));
            if ($this->value($payload, 'class') !== '' && ! $class) {
                $errors[] = ['field' => 'class', 'message' => 'Class not found'];
            }
            if ($this->value($payload, 'section') !== '' && ! $section) {
                $errors[] = ['field' => 'section', 'message' => 'Section not found'];
            }
            if ($class && $section && $class->classSections()->exists() && ! $class->classSections()->where('section_id', $section->id)->exists()) {
                $errors[] = ['field' => 'section', 'message' => 'Section is not assigned to this class'];
            }
            $this->validateDate($payload, 'date_of_birth', $errors);
            $this->validatePhone($payload, 'phone', $errors, false);
            $this->validateEmail($payload, 'email', $errors);
            $key = 'student:'.$this->value($payload, 'admission_no');
            $duplicate = $this->value($payload, 'admission_no') !== '' && (
                isset($seen[$key]) || Student::withTrashed()->where('admission_no', $this->value($payload, 'admission_no'))->exists()
            );
        }

        if (in_array($module, ['teachers', 'staff'], true)) {
            $this->validateEmail($payload, 'email', $errors, true);
            $this->validatePhone($payload, 'phone', $errors, false);
            $this->validateDate($payload, 'joining_date', $errors);
            $key = 'teacher:'.$this->value($payload, 'employee_id').'|'.$this->value($payload, 'email');
            $duplicate = isset($seen[$key])
                || Teacher::withTrashed()->where('employee_id', $this->value($payload, 'employee_id'))->exists()
                || Teacher::withTrashed()->where('email', $this->value($payload, 'email'))->exists();
        }

        if ($module === 'parents') {
            $this->validatePhone($payload, 'phone', $errors, true);
            $this->validateEmail($payload, 'email', $errors);
            if ($this->value($payload, 'relation') !== '' && ! in_array(strtolower($this->value($payload, 'relation')), ['father', 'mother', 'guardian'], true)) {
                $errors[] = ['field' => 'relation', 'message' => 'Relation must be father, mother, or guardian'];
            }
            $key = 'parent:'.$this->value($payload, 'phone').'|'.$this->value($payload, 'email');
            $duplicate = isset($seen[$key])
                || ParentGuardian::withTrashed()->where('phone', $this->value($payload, 'phone'))->exists()
                || ($this->value($payload, 'email') !== '' && ParentGuardian::withTrashed()->where('email', $this->value($payload, 'email'))->exists());
        }

        if ($module === 'classes') {
            $key = 'class:'.strtolower($this->value($payload, 'name'));
            $duplicate = $this->value($payload, 'name') !== '' && (isset($seen[$key]) || SchoolClass::withTrashed()->where('name', $this->value($payload, 'name'))->exists());
        }

        if ($module === 'sections') {
            if ($this->value($payload, 'class') !== '' && ! $this->findClass($this->value($payload, 'class'))) {
                $errors[] = ['field' => 'class', 'message' => 'Class not found'];
            }
            $key = 'section:'.strtolower($this->value($payload, 'name'));
            $duplicate = $this->value($payload, 'name') !== '' && (isset($seen[$key]) || Section::query()->where('name', $this->value($payload, 'name'))->exists());
        }

        if ($module === 'subjects') {
            if ($this->value($payload, 'class') !== '' && ! $this->findClass($this->value($payload, 'class'))) {
                $errors[] = ['field' => 'class', 'message' => 'Class not found'];
            }
            if ($this->value($payload, 'type') !== '' && ! in_array(strtolower($this->value($payload, 'type')), ['core', 'elective'], true)) {
                $errors[] = ['field' => 'type', 'message' => 'Type must be core or elective'];
            }
            $key = 'subject:'.strtolower($this->value($payload, 'code'));
            $duplicate = $this->value($payload, 'code') !== '' && (isset($seen[$key]) || Subject::withTrashed()->where('code', $this->value($payload, 'code'))->exists());
        }

        if ($module === 'fees') {
            $student = Student::query()->where('admission_no', $this->value($payload, 'admission_no'))->first();
            if ($this->value($payload, 'admission_no') !== '' && ! $student) {
                $errors[] = ['field' => 'admission_no', 'message' => 'Student not found'];
            }
            if ($this->value($payload, 'billing_month') !== '' && ! preg_match('/^\d{4}-\d{2}$/', $this->value($payload, 'billing_month'))) {
                $errors[] = ['field' => 'billing_month', 'message' => 'Billing month must use YYYY-MM'];
            }
            if ($this->value($payload, 'amount') !== '' && ! is_numeric($this->value($payload, 'amount'))) {
                $errors[] = ['field' => 'amount', 'message' => 'Amount must be numeric'];
            }
            $this->validateDate($payload, 'due_date', $errors);
            $key = 'fee:'.$this->value($payload, 'admission_no').'|'.$this->value($payload, 'billing_month');
            $duplicate = $student && $this->value($payload, 'billing_month') !== '' && (
                isset($seen[$key]) || FeeInvoice::query()->where('student_id', $student->id)->where('billing_month', $this->value($payload, 'billing_month'))->exists()
            );
        }

        if ($module === 'payments') {
            $invoice = FeeInvoice::query()->where('invoice_no', $this->value($payload, 'invoice_no'))->first();
            if ($this->value($payload, 'invoice_no') !== '' && ! $invoice) {
                $errors[] = ['field' => 'invoice_no', 'message' => 'Invoice not found'];
            }
            if ($this->value($payload, 'amount') !== '' && (! is_numeric($this->value($payload, 'amount')) || (float) $this->value($payload, 'amount') <= 0)) {
                $errors[] = ['field' => 'amount', 'message' => 'Amount must be greater than zero'];
            }
            if ($invoice && is_numeric($this->value($payload, 'amount')) && (float) $this->value($payload, 'amount') - $invoice->balance() > 0.009) {
                $errors[] = ['field' => 'amount', 'message' => 'Payment exceeds the remaining invoice balance'];
            }
            $this->validateDate($payload, 'payment_date', $errors);
            if ($this->value($payload, 'method') !== '' && ! in_array(strtolower($this->value($payload, 'method')), ['cash', 'bank', 'card', 'online'], true)) {
                $errors[] = ['field' => 'method', 'message' => 'Method must be cash, bank, card, or online'];
            }
            $key = 'payment:'.$this->value($payload, 'invoice_no').'|'.$this->value($payload, 'amount').'|'.$this->value($payload, 'payment_date');
            $duplicate = isset($seen[$key]);
        }

        if ($module === 'attendance') {
            $student = Student::query()->where('admission_no', $this->value($payload, 'admission_no'))->first();
            if ($this->value($payload, 'admission_no') !== '' && ! $student) {
                $errors[] = ['field' => 'admission_no', 'message' => 'Student not found'];
            }
            $this->validateDate($payload, 'attendance_date', $errors, true);
            if ($this->value($payload, 'status') !== '' && ! in_array(strtolower($this->value($payload, 'status')), ['present', 'absent', 'late', 'leave'], true)) {
                $errors[] = ['field' => 'status', 'message' => 'Status must be present, absent, late, or leave'];
            }
            $date = $this->parseDate($this->value($payload, 'attendance_date'));
            $key = 'attendance:'.$this->value($payload, 'admission_no').'|'.$date;
            $duplicate = $student && $date && (
                isset($seen[$key]) || Attendance::query()->where('student_id', $student->id)->whereDate('attendance_date', $date)->exists()
            );
        }

        if (in_array($module, ['questions', 'question_bank'], true)) {
            if ($this->value($payload, 'class') !== '' && ! $this->findClass($this->value($payload, 'class'))) {
                $errors[] = ['field' => 'class', 'message' => 'Class not found'];
            }
            if ($this->value($payload, 'subject') !== '' && ! $this->findSubject($this->value($payload, 'subject'))) {
                $errors[] = ['field' => 'subject', 'message' => 'Subject not found'];
            }
            if ($this->value($payload, 'type') !== '' && ! in_array(strtolower($this->value($payload, 'type')), ['mcq', 'true_false', 'short', 'long', 'fill_blank'], true)) {
                $errors[] = ['field' => 'type', 'message' => 'Invalid question type'];
            }
            if (strtolower($this->value($payload, 'type')) === 'mcq') {
                foreach (QuestionImportMapper::mcqErrors($payload) as $error) {
                    $errors[] = $error;
                }
            }
            $key = 'question:'.md5(strtolower($this->value($payload, 'question_text')).'|'.$this->value($payload, 'class').'|'.$this->value($payload, 'subject'));
            $duplicate = isset($seen[$key]) || QuestionBank::query()->where('question_text', $this->value($payload, 'question_text'))->exists();
        }

        if ($module === 'timetable') {
            $class = $this->findClass($this->value($payload, 'class'));
            $section = $this->findSection($this->value($payload, 'section'));
            $subject = $this->findSubject($this->value($payload, 'subject'));
            if ($this->value($payload, 'class') !== '' && ! $class) {
                $errors[] = ['field' => 'class', 'message' => 'Class not found'];
            }
            if ($this->value($payload, 'section') !== '' && ! $section) {
                $errors[] = ['field' => 'section', 'message' => 'Section not found'];
            }
            if ($this->value($payload, 'subject') !== '' && ! $subject) {
                $errors[] = ['field' => 'subject', 'message' => 'Subject not found'];
            }
            if ($this->value($payload, 'teacher_email') !== '' && ! Teacher::query()->where('email', $this->value($payload, 'teacher_email'))->exists()) {
                $errors[] = ['field' => 'teacher_email', 'message' => 'Teacher not found'];
            }
            if ($this->dayNumber($this->value($payload, 'day')) === null && $this->value($payload, 'day') !== '') {
                $errors[] = ['field' => 'day', 'message' => 'Day must be Monday to Saturday'];
            }
            $key = 'slot:'.$this->value($payload, 'class').'|'.$this->value($payload, 'section').'|'.$this->value($payload, 'day').'|'.$this->value($payload, 'start_time');
            $duplicate = isset($seen[$key]);
        }

        return [$errors, $duplicate, $key];
    }

    private function importRow(string $module, array $payload, bool $update): void
    {
        match ($module) {
            'students' => $this->importStudent($payload, $update),
            'teachers', 'staff' => $this->importTeacher($payload, $update),
            'parents' => $this->importParent($payload, $update),
            'classes' => $this->importClass($payload, $update),
            'sections' => $this->importSection($payload, $update),
            'subjects' => $this->importSubject($payload, $update),
            'fees' => $this->importFee($payload, $update),
            'payments' => $this->importPayment($payload),
            'attendance' => $this->importAttendance($payload, $update),
            'questions', 'question_bank' => $this->importQuestion($payload, $update),
            'timetable' => $this->importTimetable($payload),
            default => throw new \RuntimeException('Unsupported import module.'),
        };
    }

    private function importStudent(array $payload, bool $update): void
    {
        [$first, $last] = $this->splitName($payload);
        $class = $this->findClass($this->value($payload, 'class'));
        $section = $this->findSection($this->value($payload, 'section'));
        $session = AcademicSession::current();
        if (! $session || ! $class || ! $section) {
            throw new \RuntimeException('Student import needs a current session and existing class and section.');
        }

        $parent = null;
        if ($this->value($payload, 'parent_phone') !== '') {
            $parent = ParentGuardian::query()->where('phone', $this->value($payload, 'parent_phone'))->first();
        }

        $data = [
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'parent_guardian_id' => $parent?->id,
            'admission_no' => $this->value($payload, 'admission_no'),
            'roll_no' => $this->value($payload, 'roll_no') ?: null,
            'first_name' => $first,
            'last_name' => $last,
            'gender' => strtolower($this->value($payload, 'gender')) ?: null,
            'date_of_birth' => $this->parseDate($this->value($payload, 'date_of_birth')),
            'phone' => $this->value($payload, 'phone') ?: null,
            'email' => $this->value($payload, 'email') ?: null,
            'address' => $this->value($payload, 'address') ?: null,
            'status' => $this->value($payload, 'status') ?: 'active',
            'admission_date' => now()->toDateString(),
        ];

        $existing = Student::withTrashed()->where('admission_no', $data['admission_no'])->first();
        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate admission number');
        }

        if ($existing && $update) {
            $existing->restore();
            $existing->update($data);
            StudentHistory::query()->create([
                'student_id' => $existing->id,
                'academic_session_id' => $existing->academic_session_id,
                'school_class_id' => $existing->school_class_id,
                'section_id' => $existing->section_id,
                'action' => 'imported_update',
                'notes' => 'Student updated from bulk import',
                'performed_by' => auth()->id(),
            ]);

            return;
        }

        $student = Student::query()->create($data);
        StudentHistory::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'action' => 'imported',
            'notes' => 'Student imported from spreadsheet',
            'performed_by' => auth()->id(),
        ]);
    }

    private function importTeacher(array $payload, bool $update): void
    {
        $data = [
            'employee_id' => $this->value($payload, 'employee_id'),
            'first_name' => $this->value($payload, 'first_name'),
            'last_name' => $this->value($payload, 'last_name'),
            'email' => $this->value($payload, 'email'),
            'phone' => $this->value($payload, 'phone') ?: null,
            'gender' => strtolower($this->value($payload, 'gender')) ?: null,
            'qualification' => $this->value($payload, 'qualification') ?: null,
            'specialization' => $this->value($payload, 'specialization') ?: null,
            'joining_date' => $this->parseDate($this->value($payload, 'joining_date')),
            'status' => $this->value($payload, 'status') ?: 'active',
        ];

        $existing = Teacher::withTrashed()
            ->where(function ($query) use ($data) {
                $query->where('employee_id', $data['employee_id'])->orWhere('email', $data['email']);
            })
            ->first();

        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate teacher record');
        }
        if ($existing && $update) {
            $existing->restore();
            $existing->update($data);

            return;
        }

        Teacher::query()->create($data);
    }

    private function importParent(array $payload, bool $update): void
    {
        $data = [
            'first_name' => $this->value($payload, 'first_name'),
            'last_name' => $this->value($payload, 'last_name'),
            'phone' => $this->value($payload, 'phone'),
            'email' => $this->value($payload, 'email') ?: null,
            'relation' => strtolower($this->value($payload, 'relation')),
            'occupation' => $this->value($payload, 'occupation') ?: null,
            'address' => $this->value($payload, 'address') ?: null,
            'status' => $this->value($payload, 'status') ?: 'active',
        ];

        $existing = ParentGuardian::withTrashed()
            ->where(function ($query) use ($data) {
                $query->where('phone', $data['phone']);
                if ($data['email']) {
                    $query->orWhere('email', $data['email']);
                }
            })
            ->first();

        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate parent record');
        }
        if ($existing && $update) {
            $existing->restore();
            $existing->update($data);

            return;
        }

        ParentGuardian::query()->create($data);
    }

    private function importClass(array $payload, bool $update): void
    {
        $existing = SchoolClass::withTrashed()->where('name', $this->value($payload, 'name'))->first();
        $data = [
            'name' => $this->value($payload, 'name'),
            'numeric_order' => (int) ($this->value($payload, 'numeric_order') ?: 0),
            'description' => $this->value($payload, 'description') ?: null,
            'status' => $this->value($payload, 'status') ?: 'active',
        ];
        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate class name');
        }
        if ($existing && $update) {
            $existing->restore();
            $existing->update($data);

            return;
        }
        SchoolClass::query()->create($data);
    }

    private function importSection(array $payload, bool $update): void
    {
        $existing = Section::query()->where('name', $this->value($payload, 'name'))->first();
        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate section name');
        }
        $section = $existing ?: Section::query()->create(['name' => $this->value($payload, 'name')]);
        if ($existing && $update) {
            $section->update(['name' => $this->value($payload, 'name')]);
        }

        if ($this->value($payload, 'class') !== '') {
            $class = $this->findClass($this->value($payload, 'class'));
            if (! $class) {
                throw new \RuntimeException('Class not found');
            }
            ClassSection::query()->firstOrCreate(
                ['school_class_id' => $class->id, 'section_id' => $section->id],
                ['capacity' => 40]
            );
        }
    }

    private function importSubject(array $payload, bool $update): void
    {
        $existing = Subject::withTrashed()->where('code', $this->value($payload, 'code'))->first();
        $data = [
            'code' => $this->value($payload, 'code'),
            'name' => $this->value($payload, 'name'),
            'type' => strtolower($this->value($payload, 'type') ?: 'core'),
        ];
        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate subject code');
        }
        $subject = $existing;
        if ($existing && $update) {
            $existing->restore();
            $existing->update($data);
        } else {
            $subject = Subject::query()->create($data);
        }

        if ($this->value($payload, 'class') !== '') {
            $class = $this->findClass($this->value($payload, 'class'));
            if (! $class) {
                throw new \RuntimeException('Class not found');
            }
            $class->subjects()->syncWithoutDetaching([$subject->id]);
        }
    }

    private function importFee(array $payload, bool $update): void
    {
        $student = Student::query()->where('admission_no', $this->value($payload, 'admission_no'))->firstOrFail();
        $existing = FeeInvoice::query()
            ->where('student_id', $student->id)
            ->where('billing_month', $this->value($payload, 'billing_month'))
            ->first();

        if ($existing && ! $update) {
            throw new \RuntimeException('Invoice already exists for this student and month');
        }

        $amount = (float) $this->value($payload, 'amount');
        $discount = (float) ($this->value($payload, 'discount') ?: 0);
        $scholarship = (float) ($this->value($payload, 'scholarship') ?: 0);
        $total = max(0, $amount - $discount - $scholarship);
        $month = $this->value($payload, 'billing_month');
        $issue = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $due = $this->parseDate($this->value($payload, 'due_date')) ?: $issue->copy()->day(10)->toDateString();

        $data = [
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'billing_month' => $month,
            'issue_date' => $issue->toDateString(),
            'due_date' => $due,
            'subtotal' => $amount,
            'discount' => $discount,
            'scholarship' => $scholarship,
            'total_amount' => $total,
            'notes' => $this->value($payload, 'notes') ?: null,
        ];

        if ($existing && $update) {
            if ((float) $existing->paid_amount > 0) {
                throw new \RuntimeException('Paid invoices cannot be overwritten by import');
            }
            $existing->update($data + ['status' => $total <= 0 ? 'paid' : 'unpaid']);

            return;
        }

        $invoice = FeeInvoice::query()->create($data + [
            'invoice_no' => 'INV-'.strtoupper(Str::random(8)),
            'paid_amount' => 0,
            'status' => $total <= 0 ? 'paid' : 'unpaid',
        ]);
        $invoice->items()->create([
            'description' => $this->value($payload, 'notes') ?: 'Imported fee',
            'amount' => $amount,
        ]);
    }

    private function importPayment(array $payload): void
    {
        $invoice = FeeInvoice::query()->where('invoice_no', $this->value($payload, 'invoice_no'))->firstOrFail();
        $this->fees->recordPayment(
            $invoice,
            (float) $this->value($payload, 'amount'),
            strtolower($this->value($payload, 'method') ?: 'cash'),
            $this->value($payload, 'notes') ?: 'Imported payment'
        );
    }

    private function importAttendance(array $payload, bool $update): void
    {
        $student = Student::query()->where('admission_no', $this->value($payload, 'admission_no'))->firstOrFail();
        $date = $this->parseDate($this->value($payload, 'attendance_date'));
        $existing = Attendance::query()->where('student_id', $student->id)->whereDate('attendance_date', $date)->first();
        $data = [
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'attendance_date' => $date,
            'status' => strtolower($this->value($payload, 'status')),
            'remarks' => $this->value($payload, 'remarks') ?: null,
            'marked_by' => auth()->id(),
        ];
        if ($existing && ! $update) {
            throw new \RuntimeException('Attendance already exists for this student and date');
        }
        if ($existing && $update) {
            $existing->update($data);

            return;
        }
        Attendance::query()->create($data);
    }

    private function importQuestion(array $payload, bool $update): void
    {
        $payload = QuestionImportMapper::normalize($payload);
        $class = $this->findClass($this->value($payload, 'class'));
        $subject = $this->findSubject($this->value($payload, 'subject'));
        $existing = QuestionBank::query()->where('question_text', $this->value($payload, 'question_text'))->first();
        if ($existing && ! $update) {
            throw new \RuntimeException('Duplicate question text');
        }

        $type = strtolower($this->value($payload, 'type'));
        $options = QuestionImportMapper::options($payload);
        $correct = $type === 'mcq' ? QuestionImportMapper::correctLabel($payload, $options) : null;

        if ($type === 'mcq') {
            $errors = QuestionImportMapper::mcqErrors($payload);
            if ($errors !== []) {
                throw new \RuntimeException($errors[0]['message']);
            }
        }

        $data = [
            'created_by' => auth()->id(),
            'school_class_id' => $class?->id,
            'subject_id' => $subject?->id,
            'topic' => $this->value($payload, 'topic') ?: null,
            'type' => $type,
            'difficulty' => strtolower($this->value($payload, 'difficulty') ?: 'medium'),
            'marks' => (float) ($this->value($payload, 'marks') ?: 1),
            'question_text' => $this->value($payload, 'question_text'),
            'correct_answer' => $this->value($payload, 'correct_answer') ?: $correct ?: $this->value($payload, 'correct_option') ?: null,
            'explanation' => $this->value($payload, 'explanation') ?: null,
            'status' => 'draft',
            'source' => 'import',
        ];

        $question = $existing && $update ? tap($existing)->update($data) : QuestionBank::query()->create($data);
        if ($existing && $update) {
            $question = $existing->fresh();
            $question->options()->delete();
        }

        if ($type === 'mcq') {
            foreach ($options as $label => $text) {
                $question->options()->create([
                    'label' => $label,
                    'option_text' => $text,
                    'is_correct' => $correct === $label,
                ]);
            }
        }

        if ($type === 'true_false') {
            $answer = strtolower($this->value($payload, 'correct_answer') ?: 'true');
            $question->options()->create(['label' => 'True', 'option_text' => 'True', 'is_correct' => $answer === 'true']);
            $question->options()->create(['label' => 'False', 'option_text' => 'False', 'is_correct' => $answer === 'false']);
        }
    }

    private function importTimetable(array $payload): void
    {
        $session = AcademicSession::current();
        $class = $this->findClass($this->value($payload, 'class'));
        $section = $this->findSection($this->value($payload, 'section'));
        $subject = $this->findSubject($this->value($payload, 'subject'));
        $teacher = $this->value($payload, 'teacher_email') !== ''
            ? Teacher::query()->where('email', $this->value($payload, 'teacher_email'))->first()
            : null;

        $data = [
            'academic_session_id' => $session?->id,
            'school_class_id' => $class?->id,
            'section_id' => $section?->id,
            'subject_id' => $subject?->id,
            'teacher_id' => $teacher?->id,
            'day_of_week' => $this->dayNumber($this->value($payload, 'day')),
            'start_time' => $this->value($payload, 'start_time'),
            'end_time' => $this->value($payload, 'end_time'),
            'room' => $this->value($payload, 'room') ?: null,
        ];

        $conflict = $this->timetable->conflictMessage($data);
        if ($conflict) {
            throw new \RuntimeException($conflict);
        }

        TimetableSlot::query()->create($data);
    }

    private function findClass(string $name): ?SchoolClass
    {
        if ($name === '') {
            return null;
        }

        return SchoolClass::query()->where('name', $name)->first();
    }

    private function findSection(string $name): ?Section
    {
        return $name === '' ? null : Section::query()->where('name', $name)->first();
    }

    private function findSubject(string $name): ?Subject
    {
        if ($name === '') {
            return null;
        }

        return Subject::query()->where('name', $name)->orWhere('code', $name)->first();
    }

    private function splitName(array $payload): array
    {
        $first = $this->value($payload, 'first_name');
        $last = $this->value($payload, 'last_name');
        if ($first !== '') {
            return [$first, $last !== '' ? $last : '-'];
        }

        $parts = preg_split('/\s+/', $this->value($payload, 'student_name')) ?: [];
        $first = array_shift($parts) ?: 'Student';
        $last = $parts === [] ? '-' : implode(' ', $parts);

        return [$first, $last];
    }

    private function value(array $payload, string $key): string
    {
        return trim((string) ($payload[$key] ?? ''));
    }

    private function validateDate(array $payload, string $field, array &$errors, bool $required = false): void
    {
        $value = $this->value($payload, $field);
        if ($value === '') {
            if ($required) {
                $errors[] = ['field' => $field, 'message' => 'Missing required information'];
            }

            return;
        }
        if (! $this->parseDate($value)) {
            $errors[] = ['field' => $field, 'message' => 'Invalid date format'];
        }
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value))->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);
                if ($date !== false) {
                    return $date->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function validatePhone(array $payload, string $field, array &$errors, bool $required): void
    {
        $value = $this->value($payload, $field);
        if ($value === '') {
            if ($required) {
                $errors[] = ['field' => $field, 'message' => 'Missing required information'];
            }

            return;
        }
        if (! preg_match('/^\+?[0-9]{10,15}$/', preg_replace('/\s+/', '', $value) ?? '')) {
            $errors[] = ['field' => $field, 'message' => 'Invalid phone number'];
        }
    }

    private function validateEmail(array $payload, string $field, array &$errors, bool $required = false): void
    {
        $value = $this->value($payload, $field);
        if ($value === '') {
            if ($required) {
                $errors[] = ['field' => $field, 'message' => 'Missing required information'];
            }

            return;
        }
        if (! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[] = ['field' => $field, 'message' => 'Invalid email address'];
        }
    }

    private function dayNumber(string $day): ?int
    {
        $map = [
            '1' => 1, 'monday' => 1,
            '2' => 2, 'tuesday' => 2,
            '3' => 3, 'wednesday' => 3,
            '4' => 4, 'thursday' => 4,
            '5' => 5, 'friday' => 5,
            '6' => 6, 'saturday' => 6,
        ];

        return $map[strtolower($day)] ?? null;
    }
}
