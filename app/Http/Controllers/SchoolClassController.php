<?php

namespace App\Http\Controllers;

use App\Models\ClassSection;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(): View
    {
        $classes = SchoolClass::query()
            ->with(['classSections.section', 'classSections.classTeacher'])
            ->withCount('students')
            ->when(request('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('numeric_order')
            ->get();

        return view('classes.index', [
            'classes' => $classes,
            'sections' => Section::query()->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('classes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'numeric_order' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        SchoolClass::query()->create($data);

        return redirect()->route('classes.index')->with('success', 'Class created.');
    }

    public function show(SchoolClass $class): View
    {
        $class->load(['classSections.section', 'classSections.classTeacher', 'subjects', 'students.section']);

        return view('classes.show', [
            'class' => $class,
            'sections' => Section::query()->orderBy('name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
        ]);
    }

    public function edit(SchoolClass $class): View
    {
        return view('classes.edit', compact('class'));
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'numeric_order' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $class->update($data);

        return redirect()->route('classes.show', $class)->with('success', 'Class updated.');
    }

    public function toggleStatus(SchoolClass $class): RedirectResponse
    {
        $class->update(['status' => $class->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', 'Class status updated.');
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        if ($class->students()->exists()) {
            return back()->with('error', 'This class still has students assigned.');
        }

        $class->delete();

        return redirect()->route('classes.index')->with('success', 'Class deleted.');
    }

    public function assignSection(Request $request, SchoolClass $class): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'class_teacher_id' => ['nullable', 'exists:teachers,id'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        ClassSection::query()->updateOrCreate(
            ['school_class_id' => $class->id, 'section_id' => $data['section_id']],
            ['class_teacher_id' => $data['class_teacher_id'] ?? null, 'capacity' => $data['capacity']]
        );

        return back()->with('success', 'Section assigned to class.');
    }

    public function assignSubject(Request $request, SchoolClass $class): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);

        $class->subjects()->syncWithoutDetaching([
            $data['subject_id'] => ['teacher_id' => $data['teacher_id'] ?? null],
        ]);

        return back()->with('success', 'Subject assigned to class.');
    }
}
