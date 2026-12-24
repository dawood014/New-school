@extends('layouts.app')
@section('title', 'Library')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <input class="erp-input w-56" name="search" value="{{ request('search') }}" placeholder="Search title or ISBN">
            <select class="erp-input w-44" name="category_id">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select class="erp-input w-40" name="availability">
                <option value="">All stock</option>
                <option value="available" @selected(request('availability') === 'available')>Available</option>
                <option value="unavailable" @selected(request('availability') === 'unavailable')>Unavailable</option>
            </select>
            <button class="erp-btn-secondary" type="submit">Filter</button>
        </form>
        <a class="erp-btn-secondary" href="{{ route('library.report') }}">Library report</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('library.categories.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Category</h3>
            <input class="erp-input" name="name" placeholder="Category name" required>
            <button class="erp-btn" type="submit">Save category</button>
            <div class="space-y-2">
                @foreach ($categories as $category)
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('library.categories.update', $category) }}" class="flex flex-1 gap-2">
                            @csrf @method('PUT')
                            <input class="erp-input" name="name" value="{{ $category->name }}" required>
                            <button class="erp-btn-secondary">Update</button>
                        </form>
                        <form method="POST" action="{{ route('library.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                            @csrf @method('DELETE')
                            <button class="erp-btn-secondary">Delete</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </form>
        <form method="POST" action="{{ route('library.authors.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Author</h3>
            <input class="erp-input" name="name" placeholder="Author name" required>
            <button class="erp-btn" type="submit">Save author</button>
        </form>
        <form method="POST" action="{{ route('library.publishers.store') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Publisher</h3>
            <input class="erp-input" name="name" placeholder="Publisher name" required>
            <button class="erp-btn" type="submit">Save publisher</button>
        </form>
        <form method="POST" action="{{ route('library.books.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Add book</h3>
            <input class="erp-input" name="title" placeholder="Title" required>
            <input class="erp-input" name="isbn" placeholder="ISBN">
            <select class="erp-input" name="library_category_id"><option value="">Category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <select class="erp-input" name="library_author_id"><option value="">Author</option>@foreach ($authors as $author)<option value="{{ $author->id }}">{{ $author->name }}</option>@endforeach</select>
            <select class="erp-input" name="library_publisher_id"><option value="">Publisher</option>@foreach ($publishers as $publisher)<option value="{{ $publisher->id }}">{{ $publisher->name }}</option>@endforeach</select>
            <input class="erp-input" type="number" name="copies" value="1" min="1" required>
            <input class="erp-input" type="number" step="0.01" name="fine_per_day" value="10" required>
            <button class="erp-btn md:col-span-2" type="submit">Save book</button>
        </form>
        <form method="POST" action="{{ route('library.issue') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Issue book</h3>
            <select class="erp-input md:col-span-2" name="library_book_id" required>
                <option value="">Book</option>
                @foreach ($bookOptions as $book)
                    <option value="{{ $book->id }}">{{ $book->title }} ({{ $book->available_copies }} available)</option>
                @endforeach
            </select>
            <input class="erp-input" type="date" name="due_on" value="{{ now()->addDays(14)->toDateString() }}" required>
            <select class="erp-input" name="borrower" required>
                <option value="">Borrower</option>
                @foreach ($students as $student)<option value="student:{{ $student->id }}">Student · {{ $student->fullName() }}</option>@endforeach
                @foreach ($teachers as $teacher)<option value="teacher:{{ $teacher->id }}">Teacher · {{ $teacher->fullName() }}</option>@endforeach
            </select>
            <button class="erp-btn md:col-span-2" type="submit">Issue book</button>
        </form>
        <form method="POST" action="{{ route('library.reserve') }}" class="erp-card grid gap-3 p-5">
            @csrf
            <h3 class="font-semibold">Reserve book</h3>
            <select class="erp-input" name="library_book_id" required><option value="">Book</option>@foreach ($bookOptions as $book)<option value="{{ $book->id }}">{{ $book->title }}</option>@endforeach</select>
            <select class="erp-input" name="borrower" required>
                <option value="">Borrower</option>
                @foreach ($students as $student)<option value="student:{{ $student->id }}">Student · {{ $student->fullName() }}</option>@endforeach
                @foreach ($teachers as $teacher)<option value="teacher:{{ $teacher->id }}">Teacher · {{ $teacher->fullName() }}</option>@endforeach
            </select>
            <button class="erp-btn" type="submit">Reserve</button>
        </form>
        <form method="POST" action="{{ route('library.incidents.store') }}" class="erp-card grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <h3 class="md:col-span-2 font-semibold">Lost or damaged book</h3>
            <select class="erp-input" name="library_book_id" required><option value="">Book</option>@foreach ($bookOptions as $book)<option value="{{ $book->id }}">{{ $book->title }}</option>@endforeach</select>
            <select class="erp-input" name="type"><option value="lost">Lost</option><option value="damaged">Damaged</option></select>
            <select class="erp-input" name="library_loan_id"><option value="">Related loan</option>@foreach ($loans as $loan)<option value="{{ $loan->id }}">{{ $loan->book?->title }} · {{ $loan->borrowerName() }}</option>@endforeach</select>
            <input class="erp-input" type="number" step="0.01" name="charge" value="0" required>
            <input class="erp-input md:col-span-2" name="notes" placeholder="Notes">
            <button class="erp-btn md:col-span-2" type="submit">Record incident</button>
        </form>
    </div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Title</th><th>ISBN</th><th>Author</th><th>Available</th><th>Copies</th></tr></thead>
            <tbody>
            @forelse ($books as $book)
                <tr>
                    <td>{{ $book->title }}</td>
                    <td>{{ $book->isbn ?: '—' }}</td>
                    <td>{{ $book->author?->name ?: '—' }}</td>
                    <td>{{ $book->available_copies }}</td>
                    <td>{{ $book->copies }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No books found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $books->links() }}</div>

    <div class="erp-card mt-6 overflow-hidden">
        <table class="erp-table">
            <thead><tr><th>Issued book</th><th>Borrower</th><th>Due</th><th></th></tr></thead>
            <tbody>
            @forelse ($loans as $loan)
                <tr>
                    <td>{{ $loan->book?->title }}</td>
                    <td>{{ $loan->borrowerName() }}</td>
                    <td>{{ $loan->due_on->format('d M Y') }}</td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('library.return', $loan) }}">@csrf<button class="erp-btn-secondary" type="submit">Return</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No open loans.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
