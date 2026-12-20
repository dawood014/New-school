@php $teacher = $teacher ?? null; @endphp
<div class="grid gap-4 md:grid-cols-2">
    <div><label class="mb-1 block text-sm font-medium">Employee ID</label><input class="erp-input" name="employee_id" value="{{ old('employee_id', $teacher?->employee_id ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Email</label><input class="erp-input" type="email" name="email" value="{{ old('email', $teacher?->email ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">First name</label><input class="erp-input" name="first_name" value="{{ old('first_name', $teacher?->first_name ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Last name</label><input class="erp-input" name="last_name" value="{{ old('last_name', $teacher?->last_name ?? '') }}" required></div>
    <div><label class="mb-1 block text-sm font-medium">Phone</label><input class="erp-input" name="phone" value="{{ old('phone', $teacher?->phone ?? '') }}"></div>
    <div>
        <label class="mb-1 block text-sm font-medium">Gender</label>
        <select class="erp-input" name="gender">
            <option value="">Select</option>
            @foreach (['male','female','other'] as $gender)
                <option value="{{ $gender }}" @selected(old('gender', $teacher?->gender ?? '') === $gender)>{{ ucfirst($gender) }}</option>
            @endforeach
        </select>
    </div>
    <div><label class="mb-1 block text-sm font-medium">Joining date</label><input class="erp-input" type="date" name="joining_date" value="{{ old('joining_date', optional($teacher?->joining_date)->format('Y-m-d')) }}"></div>
    <div><label class="mb-1 block text-sm font-medium">Qualification</label><input class="erp-input" name="qualification" value="{{ old('qualification', $teacher?->qualification ?? '') }}"></div>
    <div><label class="mb-1 block text-sm font-medium">Specialization</label><input class="erp-input" name="specialization" value="{{ old('specialization', $teacher?->specialization ?? '') }}"></div>
    <div>
        <label class="mb-1 block text-sm font-medium">Status</label>
        <select class="erp-input" name="status">
            <option value="active" @selected(old('status', $teacher?->status ?? 'active') === 'active')">Active</option>
            <option value="inactive" @selected(old('status', $teacher?->status ?? '') === 'inactive')">Inactive</option>
        </select>
    </div>
    <div class="md:col-span-2"><label class="mb-1 block text-sm font-medium">Address</label><textarea class="erp-input" name="address">{{ old('address', $teacher?->address ?? '') }}</textarea></div>
    <div><label class="mb-1 block text-sm font-medium">Photograph</label><input class="erp-input" type="file" name="photo" accept="image/*"></div>
    @unless(isset($teacher))
        <div class="flex items-center gap-2 pt-6"><input type="checkbox" name="create_login" value="1"><span class="text-sm">Create teacher login</span></div>
        <div><label class="mb-1 block text-sm font-medium">Login password</label><input class="erp-input" type="password" name="password"></div>
    @endunless
</div>
