<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\AdmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AdmissionController extends Controller
{
    public function __construct(private AdmissionService $admissions)
    {
    }

    public function applyForm(): View
    {
        return view('admissions.apply', $this->formData());
    }

    public function apply(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $files = $this->documentFiles($request);
        unset($data['birth_certificate'], $data['previous_report'], $data['guardian_id']);

        $application = $this->admissions->submit($data, $files, 'online');

        return redirect()->route('admissions.track', ['application_no' => $application->application_no])
            ->with('success', 'Application submitted. Your tracking number is '.$application->application_no.'.');
    }

    public function trackForm(): View
    {
        return view('admissions.track');
    }

    public function track(Request $request): View
    {
        $application = null;
        if ($request->filled('application_no')) {
            $application = AdmissionApplication::query()
                ->with(['schoolClass', 'academicSession', 'histories'])
                ->where('application_no', $request->string('application_no'))
                ->first();
        }

        return view('admissions.track', compact('application'));
    }

    public function index(Request $request): View
    {
        $applications = AdmissionApplication::query()
            ->with(['schoolClass', 'academicSession', 'student'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('application_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->class_id, fn ($q, $id) => $q->where('school_class_id', $id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admissions.index', [
            'applications' => $applications,
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admissions.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $files = $this->documentFiles($request);
        unset($data['birth_certificate'], $data['previous_report'], $data['guardian_id']);
        $application = $this->admissions->submit($data, $files, 'manual');

        return redirect()->route('admissions.show', $application)->with('success', 'Admission application registered.');
    }

    public function show(AdmissionApplication $admission): View
    {
        $admission->load(['schoolClass', 'section', 'academicSession', 'documents', 'histories.performer', 'student']);

        return view('admissions.show', [
            'application' => $admission,
            'sections' => Section::query()->orderBy('name')->get(),
        ]);
    }

    public function review(AdmissionApplication $admission): RedirectResponse
    {
        return $this->run(fn () => $this->admissions->markUnderReview($admission), 'Application moved to review.');
    }

    public function verifyDocument(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        $data = $request->validate([
            'document_id' => ['required', 'exists:admission_documents,id'],
            'status' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->run(
            fn () => $this->admissions->verifyDocument($admission, (int) $data['document_id'], $data['status'], $data['notes'] ?? null),
            'Document review saved.'
        );
    }

    public function approve(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);

        return $this->run(fn () => $this->admissions->approve($admission, $data['notes'] ?? null), 'Application approved.');
    }

    public function reject(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:500']]);

        return $this->run(fn () => $this->admissions->reject($admission, $data['notes']), 'Application rejected.');
    }

    public function enroll(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'create_login' => ['nullable', 'boolean'],
        ]);

        try {
            $student = $this->admissions->enroll($admission, (int) $data['section_id'], $request->boolean('create_login'));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('students.show', $student)->with('success', 'Student enrolled from admission application.');
    }

    public function report(Request $request): View
    {
        $rows = AdmissionApplication::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $applications = AdmissionApplication::query()
            ->with(['schoolClass', 'academicSession'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admissions.report', compact('rows', 'applications'));
    }

    private function run(callable $callback, string $success): RedirectResponse
    {
        try {
            $callback();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'religion' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_relation' => ['required', 'in:father,mother,guardian'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'admission_fee' => ['nullable', 'numeric', 'min:0'],
            'birth_certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'previous_report' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'guardian_id' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);
    }

    private function documentFiles(Request $request): array
    {
        return [
            'Birth certificate' => $request->file('birth_certificate'),
            'Previous report' => $request->file('previous_report'),
            'Guardian ID' => $request->file('guardian_id'),
        ];
    }

    private function formData(): array
    {
        $schoolId = $this->publicSchoolId();

        return [
            'schools' => School::query()->where('status', 'active')->orderBy('name')->get(),
            'selectedSchoolId' => $schoolId,
            'sessions' => AcademicSession::query()->withoutGlobalScopes()->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->latest()->get(),
            'classes' => SchoolClass::query()->withoutGlobalScopes()->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->orderBy('numeric_order')->get(),
            'currentSession' => AcademicSession::query()->withoutGlobalScopes()->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))->where('is_current', true)->first()
                ?? AcademicSession::current(),
        ];
    }

    private function publicSchoolId(): ?int
    {
        if (auth()->user()?->school_id) {
            return (int) auth()->user()->school_id;
        }

        if (request()->filled('school_id')) {
            return (int) request()->integer('school_id');
        }

        $slug = request()->string('school')->toString();

        return School::query()->when($slug !== '', fn ($q) => $q->where('slug', $slug))->where('status', 'active')->value('id')
            ?: School::query()->where('slug', 'default-school')->value('id');
    }
}
