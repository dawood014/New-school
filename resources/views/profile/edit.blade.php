@extends('layouts.app')
@section('title', 'My Profile')
@section('eyebrow', 'Account')
@section('content')
    @php
        $photoUrl = $user->photoUrl();
        $linkedPhone = $student?->phone ?: ($teacher?->phone ?: ($parent?->phone ?: $user->phone));
    @endphp
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="erp-card p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="erp-profile-avatar erp-profile-avatar-lg" aria-hidden="true">
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="">
                    @else
                        <span>{{ $user->initials() }}</span>
                    @endif
                </div>
                <div class="min-w-0">
                    <h3 class="text-xl font-semibold">{{ $user->name }}</h3>
                    <p class="text-sm text-slate-500">{{ $user->role?->name }} · {{ $user->email }}</p>
                    <p class="mt-2 text-sm text-slate-600">Update your personal details. Role, class, and other school records stay with the office.</p>
                </div>
            </div>
        </div>

        <div class="erp-card p-6">
            <h3 class="text-lg font-semibold">Personal information</h3>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <label class="text-sm font-medium">Full name <span class="text-red-600">*</span>
                    <input class="erp-input mt-1" name="name" value="{{ old('name', $user->name) }}" required maxlength="150" autocomplete="name">
                </label>
                <label class="text-sm font-medium">Email address <span class="text-red-600">*</span>
                    <input class="erp-input mt-1" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
                </label>
                <label class="text-sm font-medium">Phone number @if ($parent)<span class="text-red-600">*</span>@endif
                    <input class="erp-input mt-1" name="phone" value="{{ old('phone', $linkedPhone) }}" maxlength="30" autocomplete="tel" @required($parent)>
                </label>
                <label class="text-sm font-medium">Profile photo
                    <input class="erp-input mt-1" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <span class="mt-1 block text-xs font-normal text-slate-500">JPG, PNG, or WEBP up to 2 MB.</span>
                </label>

                @if ($student || $teacher)
                    <label class="text-sm font-medium">Gender
                        <select class="erp-input mt-1" name="gender">
                            <option value="">Select</option>
                            @foreach (['male', 'female', 'other'] as $gender)
                                <option value="{{ $gender }}" @selected(old('gender', $student?->gender ?? $teacher?->gender) === $gender)>{{ ucfirst($gender) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">Date of birth
                        <input class="erp-input mt-1" type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($student?->date_of_birth ?? $teacher?->date_of_birth)->format('Y-m-d')) }}" max="{{ now()->subDay()->toDateString() }}">
                    </label>
                @endif

                @if ($student)
                    <label class="text-sm font-medium">Blood group
                        <input class="erp-input mt-1" name="blood_group" value="{{ old('blood_group', $student->blood_group) }}" maxlength="10">
                    </label>
                    <label class="text-sm font-medium">Religion
                        <input class="erp-input mt-1" name="religion" value="{{ old('religion', $student->religion) }}" maxlength="50">
                    </label>
                @endif

                @if ($teacher)
                    <label class="text-sm font-medium">Qualification
                        <input class="erp-input mt-1" name="qualification" value="{{ old('qualification', $teacher->qualification) }}" maxlength="255">
                    </label>
                    <label class="text-sm font-medium">Specialization
                        <input class="erp-input mt-1" name="specialization" value="{{ old('specialization', $teacher->specialization) }}" maxlength="255">
                    </label>
                @endif

                @if ($parent)
                    <label class="text-sm font-medium">Occupation
                        <input class="erp-input mt-1" name="occupation" value="{{ old('occupation', $parent->occupation) }}" maxlength="100">
                    </label>
                    <label class="text-sm font-medium">Relation <span class="text-red-600">*</span>
                        <select class="erp-input mt-1" name="relation" required>
                            @foreach (['father', 'mother', 'guardian'] as $relation)
                                <option value="{{ $relation }}" @selected(old('relation', $parent->relation) === $relation)>{{ ucfirst($relation) }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif

                @if ($student || $teacher || $parent)
                    <label class="text-sm font-medium md:col-span-2">Address
                        <textarea class="erp-input mt-1" name="address" rows="3" maxlength="1000">{{ old('address', $student?->address ?? $teacher?->address ?? $parent?->address) }}</textarea>
                    </label>
                @endif
            </div>
        </div>

        @if ($student || $teacher || $parent)
            <div class="erp-card p-6">
                <h3 class="text-lg font-semibold">School record</h3>
                <dl class="mt-4 grid gap-4 text-sm md:grid-cols-2">
                    @if ($student)
                        <div><dt class="text-slate-500">Admission no</dt><dd>{{ $student->admission_no }}</dd></div>
                        <div><dt class="text-slate-500">Class</dt><dd>{{ $student->schoolClass?->name }} {{ $student->section?->name }}</dd></div>
                    @endif
                    @if ($teacher)
                        <div><dt class="text-slate-500">Employee ID</dt><dd>{{ $teacher->employee_id }}</dd></div>
                        <div><dt class="text-slate-500">Joining date</dt><dd>{{ optional($teacher->joining_date)->format('d M Y') ?: '—' }}</dd></div>
                    @endif
                    @if ($parent)
                        <div class="md:col-span-2">
                            <dt class="text-slate-500">Children</dt>
                            <dd>
                                @forelse ($parent->students as $child)
                                    {{ $child->fullName() }}@if (! $loop->last), @endif
                                @empty
                                    —
                                @endforelse
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        @endif

        <div class="erp-card p-6">
            <h3 class="text-lg font-semibold">Change password</h3>
            <p class="mt-1 text-sm text-slate-500">Leave these fields blank to keep your current password. A new password must be at least 8 characters.</p>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <label class="text-sm font-medium md:col-span-2">Current password
                    <input class="erp-input mt-1" type="password" name="current_password" autocomplete="current-password">
                </label>
                <label class="text-sm font-medium">New password
                    <input class="erp-input mt-1" type="password" name="password" autocomplete="new-password">
                </label>
                <label class="text-sm font-medium">Confirm new password
                    <input class="erp-input mt-1" type="password" name="password_confirmation" autocomplete="new-password">
                </label>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button class="erp-btn" type="submit">Save Changes</button>
            <a class="erp-btn-secondary" href="{{ route('dashboard') }}">Cancel</a>
        </div>
    </form>
@endsection
