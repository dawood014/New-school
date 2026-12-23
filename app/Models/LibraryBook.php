<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'library_category_id', 'library_author_id', 'library_publisher_id',
        'isbn', 'title', 'copies', 'available_copies', 'fine_per_day', 'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(LibraryCategory::class, 'library_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(LibraryAuthor::class, 'library_author_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(LibraryPublisher::class, 'library_publisher_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class);
    }
}
