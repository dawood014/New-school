<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\ParentGuardian;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentHistory;
use App\Models\User;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with(['schoolClass', 'section', 'parentGuardian', 'user'])
            ->withCount(['attendances', 'invoices', 'results', 'certificates', 'marks'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('admission_no', 'like', "%{$search}%");
                });
            })
            ->when($request->class_id, fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('students.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            if ($request->boolean('create_login') && ! empty($data['email'])) {
                $user = User::query()->create([
                    'role_id' => Role::query()->where('slug', 'student')->value('id'),
                    'name' => $data['first_name'].' '.$data['last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => $request->input('password', 'password'),
                    'status' => 'active',
                ]);
                $data['user_id'] = $user->id;
            }

            if ($request->hasFile('photo')) {
                $data['photo_path'] = $request->file('photo')->store('students', 'public');
            }

            unset($data['create_login'], $data['password'], $data['photo']);
            $student = Student::query()->create($data);

            StudentHistory::query()->create([
                'student_id' => $student->id,
                'academic_session_id' => $student->academic_session_id,
                'school_class_id' => $student->school_class_id,
                'section_id' => $student->section_id,
                'action' => 'admitted',
                'notes' => 'Student admitted',
                'performed_by' => auth()->id(),
            ]);

            ActivityLog::record('student.created', 'Admitted student '.$student->fullName());
        });

        return redirect()->route('students.index')->with('success', 'Student registered successfully.');
    }

    public function show(Student $student): View
    {
        $student->load(['user', 'schoolClass', 'section', 'parentGuardian', 'academicSession', 'documents', 'histories.schoolClass', 'histories.section', 'attendances', 'invoices', 'results.examination']);

        return view('students.show', [
            'student' => $student,
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->latest()->get(),
        ]);
    }

    public function edit(Student $student): View
    {
        return view('students.edit', array_merge($this->formData(), ['student' => $student]));
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validated($request, $student->id);
        unset($data['create_login'], $data['password'], $data['photo']);

        if ($request->hasFile('photo')) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('students', 'public');
        }

        $student->update($data);
        ActivityLog::record('student.updated', 'Updated student '.$student->fullName());

        return redirect()->route('students.show', $student)->with('success', 'Student profile updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole(['super_admin', 'school_admin']), 403);
        $this->assertSameSchool($student);

        $related = [
            'attendance' => $student->attendances()->count(),
            'fees' => $student->invoices()->count(),
            'marks' => $student->marks()->count(),
            'results' => $student->results()->count(),
            'certificates' => $student->certificates()->count(),
        ];

        DB::transaction(function () use ($student, $related) {
            StudentHistory::query()->create([
                'student_id' => $student->id,
                'academic_session_id' => $student->academic_session_id,
                'school_class_id' => $student->school_class_id,
                'section_id' => $student->section_id,
                'action' => 'deleted',
                'notes' => 'Soft deleted. Related attendance '.$related['attendance']
                    .', fees '.$related['fees']
                    .', examination marks '.$related['marks']
                    .', results '.$related['results']
                    .', certificates '.$related['certificates'].' were retained.',
                'performed_by' => auth()->id(),
            ]);

            if ($student->user) {
                $student->user->update(['status' => 'inactive']);
            }

            $student->update(['status' => 'withdrawn']);
            $student->delete();
        });

        ActivityLog::record('student.deleted', 'Deleted student '.$student->fullName().' and retained related academic records.');

        return redirect()->route('students.index')->with('success', 'Student deleted. Attendance, fee, examination, result, and certificate history were retained, and the login account was disabled.');
    }

    private function assertSameSchool(Student $student): void
    {
        $user = auth()->user();
        if ($user->hasRole('super_admin') || ! $user->school_id) {
            return;
        }

        abort_unless((int) $student->school_id === (int) $user->school_id, 403);
    }

    public function archive(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $student->update(['status' => 'withdrawn']);
        StudentHistory::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'action' => 'archived',
            'notes' => $data['notes'],
            'performed_by' => auth()->id(),
        ]);
        ActivityLog::record('student.archived', 'Archived student '.$student->fullName());

        return redirect()->route('students.index')->with('success', 'Student archived. Academic and fee history were preserved.');
    }

    public function print(Student $student): View
    {
        $student->load(['schoolClass', 'section', 'parentGuardian', 'histories', 'attendances', 'invoices', 'results.examination']);

        return view('print.student', compact('student'));
    }

    public function promote(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $student->update($data + ['status' => 'active']);
        StudentHistory::query()->create($data + [
            'student_id' => $student->id,
            'action' => 'promoted',
            'performed_by' => auth()->id(),
        ]);

        return back()->with('success', 'Student promoted successfully.');
    }

    public function transfer(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string']]);
        $student->update(['status' => 'transferred']);
        StudentHistory::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'action' => 'transferred',
            'notes' => $data['notes'],
            'performed_by' => auth()->id(),
        ]);

        return back()->with('success', 'Student marked as transferred.');
    }

    public function withdraw(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string']]);
        $student->update(['status' => 'withdrawn']);
        StudentHistory::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'action' => 'withdrawn',
            'notes' => $data['notes'],
            'performed_by' => auth()->id(),
        ]);

        return back()->with('success', 'Student withdrawn.');
    }

    public function storeDocument(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'document' => ['required', 'file', 'max:5120'],
        ]);

        StudentDocument::query()->create([
            'student_id' => $student->id,
            'title' => $data['title'],
            'file_path' => $request->file('document')->store('student-documents', 'public'),
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin->hasRole(['super_admin', 'school_admin']), 403);
        abort_unless($admin->hasRole('super_admin') || (int) $student->school_id === (int) $admin->school_id, 403);

        if (! $student->user_id) {
            return back()->with('error', 'This student does not have a login account yet. Create a login before resetting the password.');
        }

        $manual = $request->filled('password') || $request->input('mode') === 'manual';
        if ($manual) {
            $data = $request->validate([
                'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            ]);
            $password = $data['password'];
        } else {
            $password = Str::password(12);
        }

        $user = $student->user;
        $user->password = $password;
        $user->remember_token = Str::random(60);
        $user->save();

        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLog::record('student.password_reset', 'Reset login password for student '.$student->id.' by admin '.$admin->id);

        $response = back()->with('success', 'The student password was reset. Share the new password securely. The previous password cannot be displayed.');

        if (! $manual) {
            $response->with('generated_password', $password);
        }

        return $response;
    }

    private function validated(Request $request, ?int $studentId = null): array
    {
        return $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'parent_guardian_id' => ['nullable', 'exists:parent_guardians,id'],
            'admission_no' => ['required', 'string', 'max:50', SchoolUnique::rule('students', 'admission_no', $studentId)],
            'roll_no' => ['nullable', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'admission_date' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'religion' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:active,transferred,withdrawn,graduated'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'create_login' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);
    }

    private function formData(): array
    {
        return [
            'sessions' => AcademicSession::query()->latest()->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'parents' => ParentGuardian::query()->orderBy('first_name')->get(),
            'currentSession' => AcademicSession::current(),
        ];
    }
}
