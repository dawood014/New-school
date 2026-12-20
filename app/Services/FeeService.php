<?php

namespace App\Services;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeeService
{
    public function generateMonthlyInvoices(int $sessionId, int $classId, string $billingMonth, ?float $discount = 0, ?float $scholarship = 0): int
    {
        $structures = FeeStructure::query()
            ->with('feeType')
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->get();

        if ($structures->isEmpty()) {
            return 0;
        }

        $students = Student::query()
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->get();

        $created = 0;
        $dueDay = (int) ($structures->max('due_day') ?: 10);
        $issueDate = now()->startOfMonth();
        if (preg_match('/^\d{4}-\d{2}$/', $billingMonth)) {
            $issueDate = \Carbon\Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        }

        foreach ($students as $student) {
            $exists = FeeInvoice::query()
                ->where('student_id', $student->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::transaction(function () use ($student, $sessionId, $billingMonth, $structures, $discount, $scholarship, $issueDate, $dueDay, &$created) {
                $subtotal = (float) $structures->sum('amount');
                $discount = (float) $discount;
                $scholarship = (float) $scholarship;
                $total = max(0, $subtotal - $discount - $scholarship);

                $invoice = FeeInvoice::query()->create([
                    'invoice_no' => 'INV-'.strtoupper(Str::random(8)),
                    'student_id' => $student->id,
                    'academic_session_id' => $sessionId,
                    'billing_month' => $billingMonth,
                    'issue_date' => $issueDate->toDateString(),
                    'due_date' => $issueDate->copy()->day(min($dueDay, $issueDate->daysInMonth))->toDateString(),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'scholarship' => $scholarship,
                    'total_amount' => $total,
                    'paid_amount' => 0,
                    'status' => $total <= 0 ? 'paid' : 'unpaid',
                ]);

                foreach ($structures as $structure) {
                    $invoice->items()->create([
                        'fee_structure_id' => $structure->id,
                        'description' => $structure->feeType->name.' ('.$structure->frequency.')',
                        'amount' => $structure->amount,
                    ]);
                }

                $created++;
            });
        }

        return $created;
    }

    public function recordPayment(FeeInvoice $invoice, float $amount, string $method, ?string $notes = null): FeePayment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $notes) {
            $invoice->refresh();
            $balance = $invoice->balance();

            if ($amount <= 0 || $amount - $balance > 0.009) {
                throw new \InvalidArgumentException('Payment amount must be greater than zero and cannot exceed the remaining balance.');
            }

            $payment = $invoice->payments()->create([
                'receipt_no' => 'RCPT-'.strtoupper(Str::random(8)),
                'amount' => $amount,
                'payment_date' => now()->toDateString(),
                'method' => $method,
                'received_by' => auth()->id(),
                'notes' => $notes,
            ]);

            $invoice->paid_amount = (float) $invoice->paid_amount + $amount;
            $invoice->save();
            $invoice->refreshStatus();

            return $payment;
        });
    }
}
