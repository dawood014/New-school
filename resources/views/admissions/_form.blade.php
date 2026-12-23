<div class="grid gap-4 md:grid-cols-2">
    @if (! empty($schools) && $schools->count() > 1)
        <label class="text-sm font-medium md:col-span-2">School
            <select class="erp-input mt-1" name="school_id" required onchange="window.location='{{ route('admissions.apply') }}?school_id='+this.value">
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected((int) old('school_id', $selectedSchoolId) === (int) $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <input type="hidden" name="school_id" value="{{ old('school_id', $selectedSchoolId ?? '') }}">
    @endif
    <label class="text-sm font-medium">Academic session
        <select class="erp-input mt-1" name="academic_session_id" required>
            @foreach ($sessions as $session)
                <option value="{{ $session->id }}" @selected(old('academic_session_id', $currentSession?->id) == $session->id)>{{ $session->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">Class applying for
        <select class="erp-input mt-1" name="school_class_id" required>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected(old('school_class_id') == $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">First name
        <input class="erp-input mt-1" name="first_name" value="{{ old('first_name') }}" required>
    </label>
    <label class="text-sm font-medium">Last name
        <input class="erp-input mt-1" name="last_name" value="{{ old('last_name') }}" required>
    </label>
    <label class="text-sm font-medium">Email
        <input class="erp-input mt-1" type="email" name="email" value="{{ old('email') }}">
    </label>
    <label class="text-sm font-medium">Phone
        <input class="erp-input mt-1" name="phone" value="{{ old('phone') }}">
    </label>
    <label class="text-sm font-medium">Gender
        <select class="erp-input mt-1" name="gender">
            <option value="">Select</option>
            @foreach (['male','female','other'] as $gender)
                <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ ucfirst($gender) }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">Date of birth
        <input class="erp-input mt-1" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">
    </label>
    <label class="text-sm font-medium">Guardian name
        <input class="erp-input mt-1" name="guardian_name" value="{{ old('guardian_name') }}" required>
    </label>
    <label class="text-sm font-medium">Guardian phone
        <input class="erp-input mt-1" name="guardian_phone" value="{{ old('guardian_phone') }}" required>
    </label>
    <label class="text-sm font-medium">Guardian email
        <input class="erp-input mt-1" type="email" name="guardian_email" value="{{ old('guardian_email') }}">
    </label>
    <label class="text-sm font-medium">Relation
        <select class="erp-input mt-1" name="guardian_relation" required>
            @foreach (['father','mother','guardian'] as $relation)
                <option value="{{ $relation }}" @selected(old('guardian_relation', 'guardian') === $relation)>{{ ucfirst($relation) }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">Previous school
        <input class="erp-input mt-1" name="previous_school" value="{{ old('previous_school') }}">
    </label>
    <label class="text-sm font-medium">Admission fee
        <input class="erp-input mt-1" type="number" step="0.01" min="0" name="admission_fee" value="{{ old('admission_fee', 0) }}">
    </label>
    <label class="text-sm font-medium md:col-span-2">Address
        <textarea class="erp-input mt-1" name="address" rows="3">{{ old('address') }}</textarea>
    </label>
    <label class="text-sm font-medium">Birth certificate
        <input class="erp-input mt-1" type="file" name="birth_certificate" accept=".pdf,.jpg,.jpeg,.png">
    </label>
    <label class="text-sm font-medium">Previous report
        <input class="erp-input mt-1" type="file" name="previous_report" accept=".pdf,.jpg,.jpeg,.png">
    </label>
    <label class="text-sm font-medium">Guardian ID
        <input class="erp-input mt-1" type="file" name="guardian_id" accept=".pdf,.jpg,.jpeg,.png">
    </label>
</div>
