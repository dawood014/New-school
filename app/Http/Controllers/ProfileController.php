<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = $this->currentUser();

        return view('profile.edit', [
            'user' => $user,
            'student' => $user->student,
            'teacher' => $user->teacher,
            'parent' => $user->parentGuardian,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        $student = $user->student;
        $teacher = $user->teacher;
        $parent = $user->parentGuardian;
        $changingPassword = $request->filled('current_password')
            || $request->filled('password')
            || $request->filled('password_confirmation');

        $data = $request->validate($this->rules($user, $changingPassword));
        [$firstName, $lastName] = $this->splitName($data['name']);

        if (($student || $teacher || $parent) && (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100)) {
            throw ValidationException::withMessages([
                'name' => 'Each part of the full name must be 100 characters or fewer.',
            ]);
        }

        DB::transaction(function () use ($request, $user, $student, $teacher, $parent, $data, $firstName, $lastName, $changingPassword) {
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone = $data['phone'] ?? null;

            if ($changingPassword) {
                $user->password = $data['password'];
            }

            if ($request->hasFile('photo')) {
                $this->replacePhoto($user, $request->file('photo')->store('profiles', 'public'));
            }

            $user->save();

            if ($student) {
                $student->fill([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                    'religion' => $data['religion'] ?? null,
                    'address' => $data['address'] ?? null,
                    'photo_path' => $user->photo_path ?: $student->photo_path,
                ])->save();
            }

            if ($teacher) {
                $teacher->fill([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'qualification' => $data['qualification'] ?? null,
                    'specialization' => $data['specialization'] ?? null,
                    'address' => $data['address'] ?? null,
                    'photo_path' => $user->photo_path ?: $teacher->photo_path,
                ])->save();
            }

            if ($parent) {
                $parent->fill([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'occupation' => $data['occupation'] ?? null,
                    'relation' => $data['relation'] ?? $parent->relation,
                    'address' => $data['address'] ?? null,
                ])->save();
            }
        });

        ActivityLog::record('profile.updated', $user->name.' updated their profile.');

        return redirect()->route('profile')->with('success', 'Profile updated successfully.');
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user, 403);

        return $user->load(['role', 'student.schoolClass', 'student.section', 'teacher', 'parentGuardian.students.schoolClass']);
    }

    private function rules(User $user, bool $changingPassword): array
    {
        $student = $user->student;
        $teacher = $user->teacher;
        $parent = $user->parentGuardian;

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [$parent ? 'required' : 'nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => [$changingPassword ? 'required' : 'nullable', 'current_password'],
            'password' => [$changingPassword ? 'required' : 'nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];

        if ($teacher) {
            $rules['email'][] = Rule::unique('teachers', 'email')->ignore($teacher->id);
        }

        if ($parent) {
            $rules['email'][] = Rule::unique('parent_guardians', 'email')->ignore($parent->id);
        }

        if ($student || $teacher) {
            $rules['gender'] = ['nullable', 'in:male,female,other'];
            $rules['date_of_birth'] = ['nullable', 'date', 'before:today'];
            $rules['address'] = ['nullable', 'string', 'max:1000'];
        }

        if ($student) {
            $rules['blood_group'] = ['nullable', 'string', 'max:10'];
            $rules['religion'] = ['nullable', 'string', 'max:50'];
        }

        if ($teacher) {
            $rules['qualification'] = ['nullable', 'string', 'max:255'];
            $rules['specialization'] = ['nullable', 'string', 'max:255'];
        }

        if ($parent) {
            $rules['occupation'] = ['nullable', 'string', 'max:100'];
            $rules['relation'] = ['required', 'in:father,mother,guardian'];
            $rules['address'] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    private function splitName(string $name): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
        $parts = explode(' ', $normalized, 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }

    private function replacePhoto(User $user, string $path): void
    {
        $previous = collect([
            $user->photo_path,
            $user->student?->photo_path,
            $user->teacher?->photo_path,
        ])->filter()->unique();

        $user->photo_path = $path;

        foreach ($previous as $oldPath) {
            if ($oldPath !== $path) {
                Storage::disk('public')->delete($oldPath);
            }
        }
    }
}
