<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function general(): View
    {
        $this->authorizeSettings();

        return view('settings.general', [
            'settings' => SchoolSetting::current(),
            'sessions' => AcademicSession::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'brand_color' => ['nullable', 'string', 'max:20'],
            'report_header' => ['nullable', 'string', 'max:180'],
            'custom_domain' => ['nullable', 'string', 'max:150'],
        ]);

        DB::transaction(function () use ($data) {
            SchoolSetting::current()->update($data);
            if (auth()->user()?->school_id) {
                \App\Models\School::query()->whereKey(auth()->user()->school_id)->update([
                    'name' => $data['school_name'],
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'brand_color' => $data['brand_color'] ?? '#2563eb',
                    'custom_domain' => $data['custom_domain'] ?? null,
                ]);
            }

            if (! empty($data['academic_session_id'])) {
                AcademicSession::query()->update(['is_current' => false]);
                AcademicSession::query()->whereKey($data['academic_session_id'])->update(['is_current' => true]);
            }
        });

        return back()->with('success', 'School settings saved.');
    }

    public function system(): View
    {
        $this->authorizeSettings();

        return view('settings.system', [
            'settings' => SchoolSetting::current()->load('academicSession'),
            'session' => AcademicSession::current(),
        ]);
    }

    private function authorizeSettings(): void
    {
        abort_unless(auth()->user()?->hasPermission('users.manage'), 403);
    }
}
