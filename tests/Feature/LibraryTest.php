<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Student;
use App\Models\User;
use App\Services\LibraryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_admin_can_issue_and_return_a_book_and_unavailable_books_are_blocked(): void
    {
        $admin = User::query()->where('email', 'office@schoolerp.local')->firstOrFail();
        $student = Student::query()->firstOrFail();

        $this->actingAs($admin)->post('/library/books', [
            'title' => 'Physics Basics',
            'isbn' => '978000000001',
            'copies' => 1,
            'fine_per_day' => 15,
        ])->assertRedirect();

        $book = LibraryBook::query()->where('title', 'Physics Basics')->firstOrFail();

        $this->actingAs($admin)->post('/library/issue', [
            'library_book_id' => $book->id,
            'borrower' => 'student:'.$student->id,
            'due_on' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('due_on');

        $this->actingAs($admin)->post('/library/issue', [
            'library_book_id' => $book->id,
            'borrower' => 'student:'.$student->id,
            'due_on' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $book->refresh();
        $this->assertSame(0, (int) $book->available_copies);

        $this->actingAs($admin)->post('/library/issue', [
            'library_book_id' => $book->id,
            'borrower' => 'student:'.$student->id,
            'due_on' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1, LibraryLoan::query()->where('library_book_id', $book->id)->where('status', 'issued')->count());

        $loan = LibraryLoan::query()->where('library_book_id', $book->id)->firstOrFail();
        $loan->update(['due_on' => now()->subDays(2)->toDateString()]);

        $this->actingAs($admin)->post('/library/loans/'.$loan->id.'/return')->assertRedirect();

        $loan->refresh();
        $book->refresh();
        $this->assertSame('returned', $loan->status);
        $this->assertEquals(30, (float) $loan->fine_amount);
        $this->assertSame(1, (int) $book->available_copies);
    }

    public function test_student_cannot_open_library_admin(): void
    {
        $student = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $this->actingAs($student)->get('/library')->assertForbidden();
    }
}
