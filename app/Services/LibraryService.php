<?php

namespace App\Services;

use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\LibraryReservation;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LibraryService
{
    public function issue(LibraryBook $book, string $borrowerType, int $borrowerId, string $dueOn): LibraryLoan
    {
        return DB::transaction(function () use ($book, $borrowerType, $borrowerId, $dueOn) {
            $book = LibraryBook::query()->lockForUpdate()->findOrFail($book->id);

            if ($book->available_copies < 1) {
                throw new InvalidArgumentException('This book is not available for issue.');
            }

            $this->assertBorrower($borrowerType, $borrowerId);

            $open = LibraryLoan::query()
                ->where('library_book_id', $book->id)
                ->where('borrower_type', $borrowerType)
                ->where('borrower_id', $borrowerId)
                ->where('status', 'issued')
                ->exists();

            if ($open) {
                throw new InvalidArgumentException('This borrower already has an open loan for the book.');
            }

            $loan = LibraryLoan::query()->create([
                'library_book_id' => $book->id,
                'borrower_type' => $borrowerType,
                'borrower_id' => $borrowerId,
                'issued_on' => now()->toDateString(),
                'due_on' => $dueOn,
                'status' => 'issued',
                'issued_by' => auth()->id(),
            ]);

            $book->decrement('available_copies');

            LibraryReservation::query()
                ->where('library_book_id', $book->id)
                ->where('borrower_type', $borrowerType)
                ->where('borrower_id', $borrowerId)
                ->where('status', 'pending')
                ->update(['status' => 'fulfilled']);

            return $loan;
        });
    }

    public function returnLoan(LibraryLoan $loan): LibraryLoan
    {
        return DB::transaction(function () use ($loan) {
            $loan = LibraryLoan::query()->lockForUpdate()->findOrFail($loan->id);
            if ($loan->status !== 'issued') {
                throw new InvalidArgumentException('This loan has already been closed.');
            }

            $book = LibraryBook::query()->lockForUpdate()->findOrFail($loan->library_book_id);
            $returnedOn = now()->toDateString();
            $lateDays = now()->startOfDay()->gt($loan->due_on->copy()->startOfDay())
                ? (int) $loan->due_on->copy()->startOfDay()->diffInDays(now()->startOfDay())
                : 0;

            $loan->update([
                'returned_on' => $returnedOn,
                'fine_amount' => $lateDays * (float) $book->fine_per_day,
                'status' => 'returned',
            ]);

            if ($book->available_copies < $book->copies) {
                $book->increment('available_copies');
            }

            return $loan->fresh();
        });
    }

    public function reserve(LibraryBook $book, string $borrowerType, int $borrowerId): LibraryReservation
    {
        $this->assertBorrower($borrowerType, $borrowerId);

        $exists = LibraryReservation::query()
            ->where('library_book_id', $book->id)
            ->where('borrower_type', $borrowerType)
            ->where('borrower_id', $borrowerId)
            ->where('status', 'pending')
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException('A pending reservation already exists for this borrower.');
        }

        return LibraryReservation::query()->create([
            'library_book_id' => $book->id,
            'borrower_type' => $borrowerType,
            'borrower_id' => $borrowerId,
            'status' => 'pending',
        ]);
    }

    public function reportIncident(LibraryBook $book, string $type, ?int $loanId, ?string $notes, float $charge): void
    {
        DB::transaction(function () use ($book, $type, $loanId, $notes, $charge) {
            $book = LibraryBook::query()->lockForUpdate()->findOrFail($book->id);

            DB::table('library_incidents')->insert([
                'library_book_id' => $book->id,
                'library_loan_id' => $loanId,
                'type' => $type,
                'notes' => $notes,
                'charge' => $charge,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (in_array($type, ['lost', 'damaged'], true) && $book->copies > 0) {
                $book->decrement('copies');
                if ($book->available_copies > 0) {
                    $book->decrement('available_copies');
                }
            }

            if ($loanId) {
                LibraryLoan::query()->where('id', $loanId)->where('status', 'issued')->update([
                    'status' => $type,
                    'returned_on' => now()->toDateString(),
                    'fine_amount' => $charge,
                ]);
            }
        });
    }

    private function assertBorrower(string $type, int $id): void
    {
        $exists = $type === 'student'
            ? Student::query()->where('id', $id)->where('status', 'active')->exists()
            : Teacher::query()->where('id', $id)->where('status', 'active')->exists();

        if (! $exists) {
            throw new InvalidArgumentException('The selected borrower was not found.');
        }
    }
}
