@extends('layouts.app')
@section('title', 'Library report')
@section('content')
    <div class="grid gap-4 md:grid-cols-3">
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Titles</p><p class="text-2xl font-semibold">{{ $books }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Available copies</p><p class="text-2xl font-semibold">{{ $available }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Issued</p><p class="text-2xl font-semibold">{{ $issued }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Overdue</p><p class="text-2xl font-semibold">{{ $overdue }}</p></div>
        <div class="erp-card p-5"><p class="text-sm text-slate-500">Fines collected / assessed</p><p class="text-2xl font-semibold">{{ number_format($fines, 2) }}</p></div>
    </div>
    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Available</th></tr></thead>
            <tbody>
            @forelse ($rows as $book)
                <tr><td>{{ $book->title }}</td><td>{{ $book->category?->name ?: '—' }}</td><td>{{ $book->author?->name ?: '—' }}</td><td>{{ $book->available_copies }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No books in the catalogue.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
