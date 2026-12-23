<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryLoan extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'library_book_id', 'borrower_type', 'borrower_id', 'issued_on', 'due_on',
        'returned_on', 'fine_amount', 'status', 'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'due_on' => 'date',
            'returned_on' => 'date',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    public function borrowerName(): string
    {
        if ($this->borrower_type === 'student') {
            return Student::query()->find($this->borrower_id)?->fullName() ?? 'Student #'.$this->borrower_id;
        }

        return Teacher::query()->find($this->borrower_id)?->fullName() ?? 'Teacher #'.$this->borrower_id;
    }
}
