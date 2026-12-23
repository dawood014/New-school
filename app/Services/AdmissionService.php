<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\AdmissionApplication;
use App\Models\AdmissionHistory;
use App\Models\FeeInvoice;
use App\Models\ParentGuardian;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AdmissionService
{
    public function submit(array $data, array $files = [], string $source = 'online'): AdmissionApplication
    {
        return DB::transaction(function () use ($data, $files, $source) {
            $schoolId = $data['school_id']
                ?? auth()->user()?->school_id
                ?? \App\Models\School::query()->where('slug', 'default-school')->value('id')
                ?? \App\Models\School::query()->value('id');

            $application = AdmissionApplication::query()->create($data + [
                'school_id' => $schoolId,
                'application_no' => $this->nextApplicationNo(),
                'source' => $source,
                'status' => 'submitted',
                'fee_status' => ((float) ($data['admission_fee'] ?? 0)) > 0 ? 'unpaid' : 'not_required',
            ]);

            foreach ($files as $title => $file) {
                if ($file instanceof UploadedFile) {
                    $application->documents()->create([
                        'title' => $title,
                        'file_path' => $file->store('admissions', 'public'),
                        'status' => 'pending',
                    ]);
                }
            }

            $this->history($application, 'submitted', null, 'submitted', 'Application submitted.');
            ActivityLog::record('admission.submitted', 'Admission application '.$application->application_no.' submitted.');

            return $application;
        });
    }

    public function markUnderReview(AdmissionApplication $application, ?string $notes = null): void
    {
        $this->transition($application, ['submitted'], 'under_review', 'review_started', $notes ?: 'Application moved to review.');
    }

    public function verifyDocument(AdmissionApplication $application, int $documentId, string $status, ?string $notes = null): void
    {
        $document = $application->documents()->whereKey($documentId)->firstOrFail();
        $document->update([
            'status' => $status,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $notes,
        ]);

        if ($application->documentsVerified() && in_array($application->status, ['submitted', 'under_review'], true)) {
            $this->transition($application, [$application->status], 'documents_verified', 'documents_verified', 'All uploaded documents verified.');
        } else {
            $this->history($application, 'document_'.$status, $application->status, $application->status, $document->title.' marked '.$status.'.');
        }
    }

    public function approve(AdmissionApplication $application, ?string $notes = null): void
    {
        if ($application->documents()->exists() && ! $application->documentsVerified()) {
            throw new InvalidArgumentException('Verify every uploaded document before approval.');
        }

        $this->transition($application, ['submitted', 'under_review', 'documents_verified'], 'approved', 'approved', $notes ?: 'Application approved.');
        $application->update([
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'decision_notes' => $notes,
        ]);
    }

    public function reject(AdmissionApplication $application, string $notes): void
    {
        $this->transition($application, ['submitted', 'under_review', 'documents_verified', 'approved'], 'rejected', 'rejected', $notes);
        $application->update([
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'decision_notes' => $notes,
        ]);
    }

    public function enroll(AdmissionApplication $application, int $sectionId, bool $createLogin = false): Student
    {
        if ($application->status !== 'approved') {
            throw new InvalidArgumentException('Only approved applications can be enrolled.');
        }

        if ($application->student_id) {
            throw new InvalidArgumentException('This application is already enrolled.');
        }

        return DB::transaction(function () use ($application, $sectionId, $createLogin) {
            $existing = $this->findExistingStudent($application);
            if ($existing) {
                $application->update([
                    'student_id' => $existing->id,
                    'section_id' => $sectionId,
                    'status' => 'enrolled',
                ]);
                $this->history($application, 'enrolled', 'approved', 'enrolled', 'Linked to existing student '.$existing->admission_no.'.');

                return $existing;
            }

            $parent = $this->resolveParent($application);
            $userId = null;
            if ($createLogin && $application->email) {
                $user = User::query()->firstOrCreate(
                    ['email' => $application->email],
                    [
                        'role_id' => Role::query()->where('slug', 'student')->value('id'),
                        'name' => $application->fullName(),
                        'phone' => $application->phone,
                        'password' => 'password',
                        'status' => 'active',
                    ]
                );
                $userId = $user->id;
            }

            $student = Student::query()->create([
                'user_id' => $userId,
                'parent_guardian_id' => $parent?->id,
                'academic_session_id' => $application->academic_session_id,
                'school_class_id' => $application->school_class_id,
                'section_id' => $sectionId,
                'admission_no' => $this->nextAdmissionNo(),
                'first_name' => $application->first_name,
                'last_name' => $application->last_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'gender' => $application->gender,
                'date_of_birth' => $application->date_of_birth,
                'admission_date' => now()->toDateString(),
                'blood_group' => $application->blood_group,
                'religion' => $application->religion,
                'address' => $application->address,
                'status' => 'active',
            ]);

            StudentHistory::query()->create([
                'student_id' => $student->id,
                'academic_session_id' => $student->academic_session_id,
                'school_class_id' => $student->school_class_id,
                'section_id' => $student->section_id,
                'action' => 'admitted',
                'notes' => 'Enrolled from admission '.$application->application_no,
                'performed_by' => auth()->id(),
            ]);

            if ((float) $application->admission_fee > 0) {
                $this->createAdmissionInvoice($student, $application);
            }

            $application->update([
                'student_id' => $student->id,
                'parent_guardian_id' => $parent?->id,
                'section_id' => $sectionId,
                'status' => 'enrolled',
            ]);

            $this->history($application, 'enrolled', 'approved', 'enrolled', 'Student record '.$student->admission_no.' created.');
            ActivityLog::record('admission.enrolled', 'Enrolled '.$student->fullName().' from '.$application->application_no.'.');

            return $student;
        });
    }

    private function findExistingStudent(AdmissionApplication $application): ?Student
    {
        if ($application->email) {
            $byEmail = Student::query()->where('email', $application->email)->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        return Student::query()
            ->where('first_name', $application->first_name)
            ->where('last_name', $application->last_name)
            ->when($application->date_of_birth, fn ($q) => $q->whereDate('date_of_birth', $application->date_of_birth))
            ->where('status', 'active')
            ->first();
    }

    private function resolveParent(AdmissionApplication $application): ?ParentGuardian
    {
        if ($application->guardian_email) {
            $existing = ParentGuardian::query()->where('email', $application->guardian_email)->first();
            if ($existing) {
                return $existing;
            }
        }

        $existingPhone = ParentGuardian::query()->where('phone', $application->guardian_phone)->first();
        if ($existingPhone) {
            return $existingPhone;
        }

        [$first, $last] = array_pad(explode(' ', trim($application->guardian_name), 2), 2, $application->guardian_name);

        return ParentGuardian::query()->create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $application->guardian_email,
            'phone' => $application->guardian_phone,
            'occupation' => $application->guardian_occupation,
            'relation' => $application->guardian_relation ?: 'guardian',
            'address' => $application->address,
            'status' => 'active',
        ]);
    }

    private function createAdmissionInvoice(Student $student, AdmissionApplication $application): void
    {
        $invoice = FeeInvoice::query()->create([
            'invoice_no' => 'INV-'.strtoupper(Str::random(8)),
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'billing_month' => now()->format('Y-m'),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'subtotal' => $application->admission_fee,
            'discount' => 0,
            'scholarship' => 0,
            'total_amount' => $application->admission_fee,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'notes' => 'Admission fee for '.$application->application_no,
        ]);

        $invoice->items()->create([
            'description' => 'Admission fee',
            'amount' => $application->admission_fee,
        ]);

        $application->update(['fee_status' => 'invoiced']);
    }

    private function transition(AdmissionApplication $application, array $from, string $to, string $action, string $notes): void
    {
        if (! in_array($application->status, $from, true)) {
            throw new InvalidArgumentException('This application cannot move from '.$application->status.' to '.$to.'.');
        }

        $previous = $application->status;
        $application->update(['status' => $to]);
        $this->history($application, $action, $previous, $to, $notes);
        ActivityLog::record('admission.'.$action, $application->application_no.' '.$notes);
    }

    private function history(AdmissionApplication $application, string $action, ?string $from, ?string $to, string $notes): void
    {
        AdmissionHistory::query()->create([
            'admission_application_id' => $application->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'performed_by' => auth()->id(),
        ]);
    }

    private function nextApplicationNo(): string
    {
        $year = now()->format('Y');
        $count = AdmissionApplication::query()->whereYear('created_at', $year)->count() + 1;

        return 'APP-'.$year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    private function nextAdmissionNo(): string
    {
        $year = now()->format('Y');
        $count = Student::query()->where('admission_no', 'like', 'ADM-'.$year.'-%')->count() + 1;
        $candidate = 'ADM-'.$year.'-'.str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        while (Student::query()->where('admission_no', $candidate)->exists()) {
            $count++;
            $candidate = 'ADM-'.$year.'-'.str_pad((string) $count, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
