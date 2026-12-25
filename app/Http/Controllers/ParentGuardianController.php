<?php

namespace App\Http\Controllers;

use App\Models\ParentGuardian;
use App\Models\Role;
use App\Models\User;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ParentGuardianController extends Controller
{
    public function index(Request $request): View
    {
        $parents = ParentGuardian::query()
            ->withCount('students')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('parents.index', compact('parents'));
    }

    public function create(): View
    {
        return view('parents.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            if ($request->boolean('create_login') && ! empty($data['email'])) {
                $user = User::query()->create([
                    'role_id' => Role::query()->where('slug', 'parent')->value('id'),
                    'name' => $data['first_name'].' '.$data['last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'password' => $request->input('password', 'password'),
                    'status' => 'active',
                ]);
                $data['user_id'] = $user->id;
            }

            unset($data['create_login'], $data['password']);
            ParentGuardian::query()->create($data);
        });

        return redirect()->route('parents.index')->with('success', 'Parent registered successfully.');
    }

    public function show(ParentGuardian $parent): View
    {
        $parent->load('students.schoolClass', 'students.section', 'user');

        return view('parents.show', compact('parent'));
    }

    public function print(ParentGuardian $parent): View
    {
        $parent->load('students.schoolClass', 'students.section');

        return view('print.parent', compact('parent'));
    }

    public function edit(ParentGuardian $parent): View
    {
        return view('parents.edit', compact('parent'));
    }

    public function update(Request $request, ParentGuardian $parent): RedirectResponse
    {
        $data = $this->validated($request, $parent->id);
        unset($data['create_login'], $data['password']);
        $parent->update($data);

        return redirect()->route('parents.show', $parent)->with('success', 'Parent updated.');
    }

    public function destroy(ParentGuardian $parent): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole(['super_admin', 'school_admin']), 403);
        $this->assertSameSchool($parent);

        $linked = $parent->students()->count();

        DB::transaction(function () use ($parent) {
            $parent->students()->update(['parent_guardian_id' => null]);

            if ($parent->user) {
                $parent->user->update(['status' => 'inactive']);
            }

            $parent->update(['status' => 'inactive']);
            $parent->delete();
        });

        \App\Models\ActivityLog::record('parent.deleted', 'Deleted parent '.$parent->fullName().'. '.$linked.' linked student record(s) were preserved.');

        return redirect()->route('parents.index')->with('success', 'Parent deleted. Linked student records were preserved and the parent login was disabled.');
    }

    private function assertSameSchool(ParentGuardian $parent): void
    {
        $user = auth()->user();
        if ($user->hasRole('super_admin') || ! $user->school_id) {
            return;
        }

        abort_unless((int) $parent->school_id === (int) $user->school_id, 403);
    }

    public function archive(Request $request, ParentGuardian $parent): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $parent->update(['status' => 'inactive']);
        if ($parent->user) {
            $parent->user->update(['status' => 'inactive']);
        }
        \App\Models\ActivityLog::record('parent.archived', 'Archived parent '.$parent->fullName().'. '.$data['notes']);

        return redirect()->route('parents.index')->with('success', 'Parent archived. Linked student records were preserved.');
    }

    private function validated(Request $request, ?int $parentId = null): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', SchoolUnique::rule('parent_guardians', 'email', $parentId)],
            'phone' => ['required', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'relation' => ['required', 'in:father,mother,guardian'],
            'address' => ['nullable', 'string'],
            'status' => ['nullable', 'in:active,inactive'],
            'create_login' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);
    }
}
