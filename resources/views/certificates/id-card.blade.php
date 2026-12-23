<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>ID Card</title></head>
<body style="font-family: DejaVu Sans, sans-serif;">
    <div style="border: 2px solid #1d4ed8; padding: 16px; width: 320px;">
        <h2>{{ $school->school_name }}</h2>
        <p>{{ $role }} ID Card</p>
        <h3>{{ $name }}</h3>
        <p>{{ $code }}</p>
        <p>{{ $line }}</p>
    </div>
</body>
</html>
