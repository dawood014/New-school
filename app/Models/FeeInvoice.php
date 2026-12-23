<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeInvoice extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'invoice_no', 'student_id', 'academic_session_id', 'billing_month', 'issue_date', 'due_date',
        'subtotal', 'discount', 'scholarship', 'total_amount', 'paid_amount', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'scholarship' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function balance(): float
    {
        return (float) $this->total_amount - (float) $this->paid_amount;
    }

    public function refreshStatus(): void
    {
        $paid = (float) $this->paid_amount;
        $total = (float) $this->total_amount;

        $this->status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.009 < $total => 'partial',
            default => 'paid',
        };
        $this->save();
    }
}
