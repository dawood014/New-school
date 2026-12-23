<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\FeeInvoice;
use App\Models\PaymentTransaction;
use App\Models\Student;
use App\Models\User;
use App\Services\Payments\JazzCashGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_unconfigured_gateway_does_not_create_a_successful_payment(): void
    {
        config([
            'services.jazzcash.merchant_id' => null,
            'services.jazzcash.password' => null,
            'services.jazzcash.integrity_salt' => null,
        ]);

        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $invoice = $this->invoiceFor($studentUser->student);

        $this->actingAs($studentUser)->post('/fees/'.$invoice->id.'/pay-online', [
            'amount' => 100,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, PaymentTransaction::query()->count());
        $this->assertEquals(0, (float) $invoice->fresh()->paid_amount);
    }

    public function test_unverified_callback_does_not_mark_invoice_paid(): void
    {
        config([
            'services.jazzcash.merchant_id' => 'MC123',
            'services.jazzcash.password' => 'secret',
            'services.jazzcash.integrity_salt' => 'salt123',
            'services.jazzcash.sandbox' => true,
        ]);

        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $invoice = $this->invoiceFor($studentUser->student);

        $this->actingAs($studentUser)->post('/fees/'.$invoice->id.'/pay-online', [
            'amount' => 250,
        ])->assertOk();

        $transaction = PaymentTransaction::query()->firstOrFail();

        $this->post('/payments/jazzcash/return', [
            'pp_TxnRefNo' => $transaction->merchant_reference,
            'pp_Amount' => '25000',
            'pp_ResponseCode' => '000',
            'pp_SecureHash' => 'INVALID',
        ])->assertRedirect();

        $this->assertSame('failed', $transaction->fresh()->status);
        $this->assertEquals(0, (float) $invoice->fresh()->paid_amount);
    }

    public function test_verified_gateway_response_records_payment(): void
    {
        config([
            'services.jazzcash.merchant_id' => 'MC123',
            'services.jazzcash.password' => 'secret',
            'services.jazzcash.integrity_salt' => 'salt123',
            'services.jazzcash.sandbox' => true,
        ]);

        $studentUser = User::query()->where('email', 'student@schoolerp.local')->firstOrFail();
        $invoice = $this->invoiceFor($studentUser->student);

        $this->actingAs($studentUser)->post('/fees/'.$invoice->id.'/pay-online', [
            'amount' => 250,
        ])->assertOk();

        $transaction = PaymentTransaction::query()->firstOrFail();
        $payload = [
            'pp_TxnRefNo' => $transaction->merchant_reference,
            'pp_Amount' => '25000',
            'pp_ResponseCode' => '000',
            'pp_ResponseMessage' => 'Success',
            'pp_RetreivalReferenceNo' => 'RRN123',
        ];
        $payload['pp_SecureHash'] = app(JazzCashGateway::class)->hash($payload);

        $this->post('/payments/jazzcash/return', $payload)->assertRedirect();

        $this->assertSame('paid', $transaction->fresh()->status);
        $this->assertEquals(250, (float) $invoice->fresh()->paid_amount);
    }

    private function invoiceFor(Student $student): FeeInvoice
    {
        return FeeInvoice::query()->create([
            'invoice_no' => 'INV-TEST-1',
            'student_id' => $student->id,
            'academic_session_id' => AcademicSession::query()->value('id'),
            'billing_month' => now()->format('Y-m'),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => 1000,
            'discount' => 0,
            'scholarship' => 0,
            'total_amount' => 1000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
    }
}
