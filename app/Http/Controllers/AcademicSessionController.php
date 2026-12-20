<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function index(): View
    {
        return view('sessions.index', [
            'sessions' => AcademicSession::query()->latest('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_current')) {
            AcademicSession::query()->update(['is_current' => false]);
            $data['is_current'] = true;
        }

        $session = AcademicSession::query()->create($data);

        if ($session->is_current) {
            SchoolSetting::current()->update(['academic_session_id' => $session->id]);
        }

        return back()->with('success', 'Academic session created.');
    }

    public function update(Request $request, AcademicSession $session): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_current')) {
            AcademicSession::query()->where('id', '!=', $session->id)->update(['is_current' => false]);
            $data['is_current'] = true;
            SchoolSetting::current()->update(['academic_session_id' => $session->id]);
        }

        $session->update($data);

        return back()->with('success', 'Academic session updated.');
    }

    public function destroy(AcademicSession $session): RedirectResponse
    {
        if ($session->students()->exists()) {
            return back()->with('error', 'This session still has enrolled students.');
        }

        $session->delete();

        return back()->with('success', 'Academic session deleted.');
    }

    public function create(): View
    {
        return redirect()->route('sessions.index');
    }

    public function show(AcademicSession $session): View
    {
        return redirect()->route('sessions.index');
    }

    public function edit(AcademicSession $session): View
    {
        return redirect()->route('sessions.index');
    }
}
