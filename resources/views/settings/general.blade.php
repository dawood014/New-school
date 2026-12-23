@extends('layouts.app')
@section('title', 'General Settings')
@section('content')
    <form method="POST" action="{{ route('settings.general.update') }}" class="erp-card grid gap-4 p-6 md:grid-cols-2">
        @csrf
        @method('PUT')
        <label class="text-sm font-medium">School name <span class="text-red-600">*</span>
            <input class="erp-input mt-1" name="school_name" value="{{ old('school_name', $settings->school_name) }}" required>
        </label>
        <label class="text-sm font-medium">Email
            <input class="erp-input mt-1" type="email" name="email" value="{{ old('email', $settings->email) }}" placeholder="office@school.edu">
        </label>
        <label class="text-sm font-medium">Phone
            <input class="erp-input mt-1" name="phone" value="{{ old('phone', $settings->phone) }}" placeholder="School phone number">
        </label>
        <label class="text-sm font-medium">Current academic session
            <select class="erp-input mt-1" name="academic_session_id">
                <option value="">Select session</option>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}" @selected(old('academic_session_id', $settings->academic_session_id) == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium md:col-span-2">Address
            <textarea class="erp-input mt-1" name="address" rows="3" placeholder="School address">{{ old('address', $settings->address) }}</textarea>
        </label>
        <label class="text-sm font-medium">Brand color
            <input class="erp-input mt-1" name="brand_color" value="{{ old('brand_color', $settings->brand_color) }}" placeholder="#2563eb">
        </label>
        <label class="text-sm font-medium">Report header
            <input class="erp-input mt-1" name="report_header" value="{{ old('report_header', $settings->report_header) }}" placeholder="Printed report heading">
        </label>
        <label class="text-sm font-medium md:col-span-2">Custom domain
            <input class="erp-input mt-1" name="custom_domain" value="{{ old('custom_domain', auth()->user()->school_id ? optional(\App\Models\School::query()->find(auth()->user()->school_id))->custom_domain : '') }}" placeholder="school.example.com">
        </label>
        <div class="md:col-span-2">
            <button class="erp-btn" type="submit">Save school settings</button>
        </div>
    </form>
@endsection
