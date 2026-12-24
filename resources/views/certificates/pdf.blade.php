<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>{{ $certificate->certificate_no }}</title></head>
<body style="font-family: DejaVu Sans, sans-serif;">
    <h1>{{ $school->school_name }}</h1>
    <p>{{ $school->address }} {{ $school->phone }}</p>
    <h2>{{ $certificate->title }}</h2>
    <p>Certificate no: {{ $certificate->certificate_no }}</p>
    <p>School: {{ $school->school_name }}</p>
    @if ($certificate->student)
        <p>Student: {{ $certificate->student->fullName() }}</p>
        <p>Student ID: {{ $certificate->student->admission_no }}</p>
        @php
            $className = $certificate->student->schoolClass?->name ?: '';
            $sectionName = $certificate->student->section?->name ?: '';
            $classLabel = $className;
            if ($sectionName !== '' && ($className === '' || (! str_ends_with($className, $sectionName) && ! str_contains($className, ' - '.$sectionName)))) {
                $classLabel = trim($className.' '.$sectionName);
            }
        @endphp
        <p>Class: {{ $classLabel }}</p>
    @elseif ($certificate->teacher)
        <p>Teacher: {{ $certificate->teacher->fullName() }}</p>
        <p>Employee ID: {{ $certificate->teacher->employee_id }}</p>
    @endif
    <p>{{ $certificate->body }}</p>
    <p>Issued on {{ $certificate->issued_at->format('d M Y') }}</p>
</body>
</html>
