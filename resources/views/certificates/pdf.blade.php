<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>{{ $certificate->certificate_no }}</title></head>
<body style="font-family: DejaVu Sans, sans-serif;">
    <h1>{{ $school->school_name }}</h1>
    <p>{{ $school->address }} {{ $school->phone }}</p>
    <h2>{{ $certificate->title }}</h2>
    <p>Certificate no: {{ $certificate->certificate_no }}</p>
    <p>{{ $certificate->body }}</p>
    <p>Issued on {{ $certificate->issued_at->format('d M Y') }}</p>
</body>
</html>
