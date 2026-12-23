<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(): View
    {
        return view('sections.index', [
            'sections' => Section::query()->withCount('students')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', SchoolUnique::rule('sections', 'name')],
        ]);

        Section::query()->create($data);

        return back()->with('success', 'Section created.');
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', SchoolUnique::rule('sections', 'name', $section->id)],
        ]);

        $section->update($data);

        return back()->with('success', 'Section updated.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        if ($section->students()->exists()) {
            return back()->with('error', 'This section still has students assigned.');
        }

        $section->delete();

        return back()->with('success', 'Section deleted.');
    }

    public function create(): View
    {
        return redirect()->route('sections.index');
    }

    public function show(Section $section): View
    {
        return redirect()->route('sections.index');
    }

    public function edit(Section $section): View
    {
        return redirect()->route('sections.index');
    }
}
