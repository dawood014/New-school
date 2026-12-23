<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $teachers = Teacher::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('teachers.index', compact('teachers'));
    }

    public function create(): View
    {
        return view('teachers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            if ($request->boolean('create_login')) {
                $user = User::query()->create([
                    'role_id' => Role::query()->where('slug', 'teacher')->value('id'),
                    'name' => $data['first_name'].' '.$data['last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => $request->input('password', 'password'),
                    'status' => 'active',
                ]);
                $data['user_id'] = $user->id;
            }

            if ($request->hasFile('photo')) {
                $data['photo_path'] = $request->file('photo')->store('teachers', 'public');
            }

            unset($data['create_login'], $data['password'], $data['photo']);
            $teacher = Teacher::query()->create($data);
            ActivityLog::record('teacher.created', 'Registered teacher '.$teacher->fullName());
        });

        return redirect()->route('teachers.index')->with('success', 'Teacher registered successfully.');
    }

    public function show(Teacher $teacher): View
    {
        $teacher->load(['classSections.schoolClass', 'classSections.section', 'attendances']);

        return view('teachers.show', compact('teacher'));
    }

    public function print(Teacher $teacher): View
    {
        $teacher->load(['classSections.schoolClass', 'classSections.section']);

        return view('print.teacher', compact('teacher'));
    }

    public function edit(Teacher $teacher): View
    {
        return view('teachers.edit', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $data = $this->validated($request, $teacher->id);
        unset($data['create_login'], $data['password'], $data['photo']);

        if ($request->hasFile('photo')) {
            if ($teacher->photo_path) {
                Storage::disk('public')->delete($teacher->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('teachers', 'public');
        }

        $teacher->update($data);

        return redirect()->route('teachers.show', $teacher)->with('success', 'Teacher updated.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();
        ActivityLog::record('teacher.archived', 'Archived teacher '.$teacher->fullName());

        return redirect()->route('teachers.index')->with('success', 'Teacher archived.');
    }

    public function toggleStatus(Teacher $teacher): RedirectResponse
    {
        $teacher->update(['status' => $teacher->status === 'active' ? 'inactive' : 'active']);
        ActivityLog::record('teacher.status', 'Changed teacher status for '.$teacher->fullName());

        return back()->with('success', 'Teacher status updated.');
    }

    private function validated(Request $request, ?int $teacherId = null): array
    {
        return $request->validate([
            'employee_id' => ['required', 'string', 'max:50', SchoolUnique::rule('teachers', 'employee_id', $teacherId)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', SchoolUnique::rule('teachers', 'email', $teacherId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'joining_date' => ['nullable', 'date'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'create_login' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);
    }
}
