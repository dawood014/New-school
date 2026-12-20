@extends('layouts.app')
@section('title', 'Homework')
@section('content')
    <div class="space-y-3">
        @forelse ($homeworks as $homework)
            <a class="erp-card block p-5" href="{{ route('homework.show', $homework) }}">
                <h3 class="font-semibold">{{ $homework->title }}</h3>
                <p class="text-sm text-slate-500">{{ $homework->subject?->name }} · Due {{ $homework->due_date->format('d M Y') }}</p>
            </a>
        @empty
            <p class="text-slate-500">No homework found.</p>
        @endforelse
    </div>
@endsection
