<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LibraryAuthor;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryLoan;
use App\Models\LibraryPublisher;
use App\Models\LibraryReservation;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\LibraryService;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class LibraryController extends Controller
{
    public function __construct(private LibraryService $library)
    {
    }

    public function index(Request $request): View
    {
        $books = LibraryBook::query()
            ->with(['category', 'author', 'publisher'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($request->category_id, fn ($q, $id) => $q->where('library_category_id', $id))
            ->when($request->availability === 'available', fn ($q) => $q->where('available_copies', '>', 0))
            ->when($request->availability === 'unavailable', fn ($q) => $q->where('available_copies', '<', 1))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('library.index', [
            'books' => $books,
            'bookOptions' => LibraryBook::query()->where('status', 'active')->orderBy('title')->get(),
            'categories' => LibraryCategory::query()->orderBy('name')->get(),
            'authors' => LibraryAuthor::query()->orderBy('name')->get(),
            'publishers' => LibraryPublisher::query()->orderBy('name')->get(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->get(),
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('first_name')->get(),
            'loans' => LibraryLoan::query()->with('book')->where('status', 'issued')->latest()->get(),
            'reservations' => LibraryReservation::query()->with('book')->where('status', 'pending')->latest()->get(),
            'history' => LibraryLoan::query()->with('book')->latest()->limit(20)->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', SchoolUnique::rule('library_categories', 'name')]]);
        LibraryCategory::query()->create($data);

        return back()->with('success', 'Category saved.');
    }

    public function updateCategory(Request $request, LibraryCategory $category): RedirectResponse
    {
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:100', SchoolUnique::rule('library_categories', 'name', $category->id)],
        ]));

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(LibraryCategory $category): RedirectResponse
    {
        if ($category->books()->exists()) {
            return back()->with('error', 'This category still has books and cannot be deleted.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function storeAuthor(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', SchoolUnique::rule('library_authors', 'name')]]);
        LibraryAuthor::query()->create($data);

        return back()->with('success', 'Author saved.');
    }

    public function storePublisher(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', SchoolUnique::rule('library_publishers', 'name')]]);
        LibraryPublisher::query()->create($data);

        return back()->with('success', 'Publisher saved.');
    }

    public function storeBook(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'isbn' => ['nullable', 'string', 'max:40'],
            'library_category_id' => ['nullable', 'exists:library_categories,id'],
            'library_author_id' => ['nullable', 'exists:library_authors,id'],
            'library_publisher_id' => ['nullable', 'exists:library_publishers,id'],
            'copies' => ['required', 'integer', 'min:1'],
            'fine_per_day' => ['required', 'numeric', 'min:0'],
        ]);
        $data['available_copies'] = $data['copies'];
        LibraryBook::query()->create($data + ['status' => 'active']);
        ActivityLog::record('library.book', 'Added book '.$data['title']);

        return back()->with('success', 'Book saved.');
    }

    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'library_book_id' => ['required', 'exists:library_books,id'],
            'borrower' => ['required', 'regex:/^(student|teacher):\d+$/'],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
        ]);

        [$borrowerType, $borrowerId] = explode(':', $data['borrower']);

        try {
            $this->library->issue(LibraryBook::query()->findOrFail($data['library_book_id']), $borrowerType, (int) $borrowerId, $data['due_on']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Book issued.');
    }

    public function returnLoan(LibraryLoan $loan): RedirectResponse
    {
        try {
            $this->library->returnLoan($loan);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Book returned. Fine: '.number_format((float) $loan->fresh()->fine_amount, 2));
    }

    public function reserve(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'library_book_id' => ['required', 'exists:library_books,id'],
            'borrower' => ['required', 'regex:/^(student|teacher):\d+$/'],
        ]);

        [$borrowerType, $borrowerId] = explode(':', $data['borrower']);

        try {
            $this->library->reserve(LibraryBook::query()->findOrFail($data['library_book_id']), $borrowerType, (int) $borrowerId);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reservation saved.');
    }

    public function incident(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'library_book_id' => ['required', 'exists:library_books,id'],
            'library_loan_id' => ['nullable', 'exists:library_loans,id'],
            'type' => ['required', 'in:lost,damaged'],
            'notes' => ['nullable', 'string', 'max:255'],
            'charge' => ['required', 'numeric', 'min:0'],
        ]);

        $this->library->reportIncident(
            LibraryBook::query()->findOrFail($data['library_book_id']),
            $data['type'],
            $data['library_loan_id'] ?? null,
            $data['notes'] ?? null,
            (float) $data['charge']
        );

        return back()->with('success', 'Incident recorded.');
    }

    public function report(): View
    {
        return view('library.report', [
            'books' => LibraryBook::query()->count(),
            'available' => LibraryBook::query()->sum('available_copies'),
            'issued' => LibraryLoan::query()->where('status', 'issued')->count(),
            'overdue' => LibraryLoan::query()->where('status', 'issued')->whereDate('due_on', '<', now())->count(),
            'fines' => LibraryLoan::query()->sum('fine_amount'),
            'rows' => LibraryBook::query()->with(['author', 'category'])->orderBy('title')->paginate(20),
        ]);
    }
}
