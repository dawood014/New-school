@php $student = $student ?? null; @endphp
<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Academic session</label>
        <select class="erp-input" name="academic_session_id" required>
            @foreach ($sessions as $session)
                <option value="{{ $session->id }}" @selected(old('academic_session_id', $student?->academic_session_id ?? $currentSession?->id) == $session->id)>{{ $session->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Admission no</label>
        <input class="erp-input" name="admission_no" value="{{ old('admission_no', $student?->admission_no ?? '') }}" required>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">First name</label>
        <input class="erp-input" name="first_name" value="{{ old('first_name', $student?->first_name ?? '') }}" required>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Last name</label>
        <input class="erp-input" name="last_name" value="{{ old('last_name', $student?->last_name ?? '') }}" required>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Class</label>
        <select class="erp-input" name="school_class_id" required>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected(old('school_class_id', $student?->school_class_id ?? '') == $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Section</label>
        <select class="erp-input" name="section_id" required>
            @foreach ($sections as $section)
                <option value="{{ $section->id }}" @selected(old('section_id', $student?->section_id ?? '') == $section->id)>{{ $section->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Parent / guardian</label>
        <select class="erp-input" name="parent_guardian_id">
            <option value="">Select parent</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected(old('parent_guardian_id', $student?->parent_guardian_id ?? '') == $parent->id)>{{ $parent->fullName() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Roll no</label>
        <input class="erp-input" name="roll_no" value="{{ old('roll_no', $student?->roll_no ?? '') }}">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Email</label>
        <input class="erp-input" type="email" name="email" value="{{ old('email', $student?->email ?? '') }}">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Phone</label>
        <input class="erp-input" name="phone" value="{{ old('phone', $student?->phone ?? '') }}">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Gender</label>
        <select class="erp-input" name="gender">
            <option value="">Select</option>
            @foreach (['male','female','other'] as $gender)
                <option value="{{ $gender }}" @selected(old('gender', $student?->gender ?? '') === $gender)>{{ ucfirst($gender) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Date of birth</label>
        <input class="erp-input" type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($student?->date_of_birth)->format('Y-m-d')) }}">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Admission date</label>
        <input class="erp-input" type="date" name="admission_date" value="{{ old('admission_date', optional($student?->admission_date)->format('Y-m-d') ?? now()->toDateString()) }}">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Status</label>
        <select class="erp-input" name="status" required>
            @foreach (['active','transferred','withdrawn','graduated'] as $status)
                <option value="{{ $status }}" @selected(old('status', $student?->status ?? 'active') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Address</label>
        <textarea class="erp-input" name="address" rows="3">{{ old('address', $student?->address ?? '') }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Photograph</label>
        <input class="erp-input" type="file" name="photo" accept="image/*">
    </div>
    @unless(isset($student))
        <div class="flex items-center gap-2 pt-6">
            <input type="checkbox" name="create_login" value="1" @checked(old('create_login'))>
            <span class="text-sm">Create student login</span>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Login password</label>
            <input class="erp-input" type="password" name="password" placeholder="Default: password">
        </div>
    @endunless
</div>
