@extends('layouts.app')
@section('title', 'Student discipline')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search incidents">
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        @if (auth()->user()->hasPermission('discipline.manage'))
            <a class="erp-btn-secondary" href="{{ route('discipline.report') }}">Discipline report</a>
        @endif
    </div>
    @if (auth()->user()->hasPermission('discipline.manage') || auth()->user()->hasRole('teacher'))
        <div class="grid gap-6 xl:grid-cols-2">
            @if (auth()->user()->hasPermission('discipline.manage'))
                <form method="POST" action="{{ route('discipline.categories.store') }}" class="erp-card grid gap-3 p-5">
                    @csrf<h3 class="font-semibold">Incident category</h3>
                    <input class="erp-input" name="name" required>
                    <select class="erp-input" name="severity"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select>
                    <button class="erp-btn">Save category</button>
                </form>
                <div class="erp-card p-5">
                    <h3 class="font-semibold">Saved categories</h3>
                    <div class="mt-3 space-y-2">
                        @forelse ($categories as $category)
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('discipline.categories.update', $category) }}" class="flex flex-1 flex-wrap gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input class="erp-input" name="name" value="{{ $category->name }}" required>
                                    <select class="erp-input w-32" name="severity">
                                        @foreach (['low','medium','high'] as $severity)
                                            <option value="{{ $severity }}" @selected($category->severity === $severity)>{{ ucfirst($severity) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="erp-btn-secondary">Update</button>
                                </form>
                                <form method="POST" action="{{ route('discipline.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="erp-btn-secondary">Delete</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No categories saved yet.</p>
                        @endforelse
                    </div>
                </div>
            @endif
            <form method="POST" action="{{ route('discipline.incidents.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
                @csrf<h3 class="md:col-span-2 font-semibold">Record incident</h3>
                <select class="erp-input" name="student_id" required><option value="">Student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
                <select class="erp-input" name="discipline_category_id"><option value="">Category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                <input class="erp-input" type="date" name="incident_date" value="{{ now()->toDateString() }}" required>
                <input class="erp-input" name="title" placeholder="Title" required>
                <textarea class="erp-input md:col-span-2" name="description" required></textarea>
                <input class="erp-input" name="action_taken" placeholder="Action / warning">
                <input class="erp-input" type="date" name="follow_up_on">
                <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" name="parent_notified" value="1"> Parent notified</label>
                <button class="erp-btn md:col-span-2">Save incident</button>
            </form>
            <form method="POST" action="{{ route('discipline.rewards.store') }}" class="erp-card grid gap-3 p-5">
                @csrf<h3 class="font-semibold">Reward / achievement</h3>
                <select class="erp-input" name="student_id" required><option value="">Student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->fullName() }}</option>@endforeach</select>
                <input class="erp-input" name="title" required>
                <input class="erp-input" type="date" name="awarded_on" value="{{ now()->toDateString() }}" required>
                <textarea class="erp-input" name="description"></textarea>
                <button class="erp-btn">Save reward</button>
            </form>
        </div>
    @endif
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Student</th><th>Incident</th><th>Action</th></tr></thead>
            <tbody>
            @forelse ($incidents as $incident)
                <tr>
                    <td>{{ $incident->incident_date->format('d M Y') }}</td>
                    <td>{{ $incident->student?->fullName() }}</td>
                    <td>{{ $incident->title }}</td>
                    <td>{{ $incident->action_taken ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No discipline records.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $incidents->links() }}</div>
    <div class="erp-card mt-6 overflow-hidden">
        <div class="border-b px-4 py-3 font-semibold">Rewards and achievements</div>
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Student</th><th>Title</th><th>Description</th></tr></thead>
            <tbody>
            @forelse ($rewards as $reward)
                <tr>
                    <td>{{ $reward->awarded_on->format('d M Y') }}</td>
                    <td>{{ $reward->student?->fullName() }}</td>
                    <td>{{ $reward->title }}</td>
                    <td>{{ $reward->description ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No rewards recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rewards->links() }}</div>
@endsection
