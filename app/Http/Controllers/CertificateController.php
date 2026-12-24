<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Teacher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        return view('certificates.index', [
            'templates' => CertificateTemplate::query()->latest()->get(),
            'issued' => IssuedCertificate::query()->with(['student', 'teacher'])
                ->when($request->search, fn ($q, $s) => $q->where('certificate_no', 'like', "%{$s}%")->orWhere('title', 'like', "%{$s}%"))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'documents' => \Illuminate\Support\Facades\DB::table('managed_documents')
                ->when(auth()->user()?->school_id, fn ($q, $id) => $q->where('school_id', $id))
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        CertificateTemplate::query()->create($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:character,bonafide,transfer,leaving,enrollment,student_id,teacher_id,custom'],
            'body' => ['required', 'string', 'max:4000'],
            'signature_name' => ['nullable', 'string', 'max:120'],
        ]));

        return back()->with('success', 'Template saved.');
    }

    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:character,bonafide,transfer,leaving,enrollment,student_id,teacher_id,custom'],
            'certificate_template_id' => ['nullable', 'exists:certificate_templates,id'],
            'student_id' => ['nullable', 'exists:students,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'title' => ['required', 'string', 'max:150'],
        ]);

        if (in_array($data['type'], ['student_id', 'character', 'bonafide', 'transfer', 'leaving', 'enrollment'], true) && empty($data['student_id'])) {
            return back()->with('error', 'Select a student for this certificate.');
        }
        if ($data['type'] === 'teacher_id' && empty($data['teacher_id'])) {
            return back()->with('error', 'Select a teacher for this ID card.');
        }

        $template = ! empty($data['certificate_template_id']) ? CertificateTemplate::query()->find($data['certificate_template_id']) : null;
        $student = ! empty($data['student_id']) ? Student::query()->with(['schoolClass', 'section'])->find($data['student_id']) : null;
        $teacher = ! empty($data['teacher_id']) ? Teacher::query()->find($data['teacher_id']) : null;
        $school = SchoolSetting::current();

        $body = $this->filledCertificateBody(
            $template?->body,
            $student,
            $teacher,
            $school
        );

        $certificate = IssuedCertificate::query()->create([
            'certificate_no' => 'CERT-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
            'type' => $data['type'],
            'certificate_template_id' => $template?->id,
            'student_id' => $student?->id,
            'teacher_id' => $teacher?->id,
            'title' => $data['title'],
            'body' => $body,
            'issued_by' => $request->user()->id,
            'issued_at' => now(),
        ]);

        ActivityLog::record('certificate.issued', 'Issued '.$certificate->certificate_no);

        return back()->with('success', 'Certificate '.$certificate->certificate_no.' issued.');
    }

    public function pdf(IssuedCertificate $certificate)
    {
        $certificate->load(['student.schoolClass', 'student.section', 'teacher']);
        $school = SchoolSetting::current();
        $certificate->body = $this->filledCertificateBody(
            $certificate->body,
            $certificate->student,
            $certificate->teacher,
            $school
        );

        return Pdf::loadView('certificates.pdf', compact('certificate', 'school'))->download($certificate->certificate_no.'.pdf');
    }

    public function studentId(Student $student)
    {
        $student->load(['schoolClass', 'section']);
        $school = SchoolSetting::current();

        return Pdf::loadView('certificates.id-card', [
            'name' => $student->fullName(),
            'code' => $student->admission_no,
            'line' => ($student->schoolClass?->name ?: '').' '.$student->section?->name,
            'photo' => $student->photo_path,
            'school' => $school,
            'role' => 'Student',
        ])->download('student-id-'.$student->admission_no.'.pdf');
    }

    public function teacherId(Teacher $teacher)
    {
        $school = SchoolSetting::current();

        return Pdf::loadView('certificates.id-card', [
            'name' => $teacher->fullName(),
            'code' => $teacher->employee_id,
            'line' => $teacher->specialization ?: 'Teacher',
            'photo' => $teacher->photo_path,
            'school' => $school,
            'role' => 'Teacher',
        ])->download('teacher-id-'.$teacher->employee_id.'.pdf');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'document' => ['required', 'file', 'max:8192'],
        ]);
        \Illuminate\Support\Facades\DB::table('managed_documents')->insert([
            'title' => $data['title'],
            'category' => $data['category'],
            'file_path' => $request->file('document')->store('documents', 'local'),
            'uploaded_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    public function downloadDocument(int $document)
    {
        $row = \Illuminate\Support\Facades\DB::table('managed_documents')->where('id', $document)->first();
        abort_unless($row && Storage::disk('local')->exists($row->file_path), 404);

        return Storage::disk('local')->download($row->file_path, $row->title);
    }

    private function filledCertificateBody(?string $templateBody, ?Student $student, ?Teacher $teacher, SchoolSetting $school): string
    {
        $body = filled($templateBody)
            ? $templateBody
            : 'This is to certify that {{name}} (ID {{admission_no}}) of class {{class}} {{section}} at {{school}}.';

        $name = $student?->fullName() ?: $teacher?->fullName() ?: '';
        $identifier = $student?->admission_no ?: $teacher?->employee_id ?: '';
        $className = $student?->schoolClass?->name ?: '';
        $sectionName = $student?->section?->name ?: '';
        $class = $className;
        if ($sectionName !== '' && $className !== '' && ! str_ends_with($className, $sectionName) && ! str_contains($className, ' - '.$sectionName)) {
            $class = trim($className.' '.$sectionName);
        } elseif ($className === '') {
            $class = $sectionName;
        }
        $replacements = [
            'name' => $name,
            'school' => $school->school_name ?: '',
            'school_name' => $school->school_name ?: '',
            'admission_no' => $identifier,
            'student_id' => $student?->admission_no ?: '',
            'id' => $identifier,
            'class' => $student?->schoolClass?->name ?: '',
            'section' => $student?->section?->name ?: '',
        ];

        foreach ($replacements as $key => $value) {
            $body = str_ireplace(
                ['{{'.$key.'}}', '{{ '.$key.' }}', '{'.$key.'}', '['.$key.']', '@{{'.$key.'}}'],
                $value,
                $body
            );
        }

        $body = $this->fillEmptyCertificateLabels($body, [
            'School Name' => $school->school_name ?: '',
            'Student Name' => $name,
            'Name' => $name,
            'Admission No' => $identifier,
            'Student ID' => $identifier,
            'ID' => $identifier,
            'Class' => $class,
            'School' => $school->school_name ?: '',
        ]);

        if ($name !== '' && ! str_contains($body, $name)) {
            $body = trim($body)."\nName: {$name}\nID: {$identifier}\nClass: {$class}\nSchool Name: ".($school->school_name ?: '');
        }

        return trim($body);
    }

    private function fillEmptyCertificateLabels(string $body, array $labels): string
    {
        foreach ($labels as $label => $value) {
            if ($value === '') {
                continue;
            }

            $pattern = '/('.preg_quote($label, '/').'\s*:)\s*(?=(?:[A-Za-z][A-Za-z ]*\s*:)|$)/i';
            $body = preg_replace($pattern, '$1 '.$value.' ', $body) ?? $body;
        }

        return trim(preg_replace('/[ \t]+/', ' ', $body) ?? $body);
    }
}
