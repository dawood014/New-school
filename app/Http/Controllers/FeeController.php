<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Services\FeeService;
use App\Support\SchoolUnique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function __construct(private FeeService $fees)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasPermission('fees.manage')) {
            if ($request->user()->hasRole(['student', 'parent'])) {
                return redirect()->route('portal.fees');
            }

            abort(403);
        }

        $invoices = FeeInvoice::query()
            ->with('student.schoolClass')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($student) use ($search) {
                            $student->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('admission_no', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('fees.index', [
            'invoices' => $invoices,
            'structures' => FeeStructure::query()->with(['schoolClass', 'feeType', 'academicSession'])->latest()->get(),
            'types' => FeeType::query()->orderBy('name')->get(),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
            'sessions' => AcademicSession::query()->latest()->get(),
            'pending' => FeeInvoice::query()->whereIn('status', ['unpaid', 'partial'])->count(),
            'collected' => FeeInvoice::query()->sum('paid_amount'),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', SchoolUnique::rule('fee_types', 'code')],
        ]);
        FeeType::query()->create($data);

        return back()->with('success', 'Fee type created.');
    }

    public function storeStructure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'frequency' => ['required', 'in:monthly,term,yearly,one_time'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        FeeStructure::query()->updateOrCreate(
            [
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $data['school_class_id'],
                'fee_type_id' => $data['fee_type_id'],
            ],
            $data
        );

        return back()->with('success', 'Fee structure saved.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'billing_month' => ['required', 'date_format:Y-m'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'scholarship' => ['nullable', 'numeric', 'min:0'],
        ]);

        $created = $this->fees->generateMonthlyInvoices(
            (int) $data['academic_session_id'],
            (int) $data['school_class_id'],
            $data['billing_month'],
            (float) ($data['discount'] ?? 0),
            (float) ($data['scholarship'] ?? 0)
        );

        return back()->with('success', $created.' invoice(s) generated.');
    }

    public function show(FeeInvoice $invoice): View
    {
        $this->authorizeInvoice($invoice);
        $invoice->load(['student.schoolClass', 'student.section', 'items', 'payments.receiver']);

        return view('fees.show', compact('invoice'));
    }

    public function print(FeeInvoice $invoice): View
    {
        $this->authorizeInvoice($invoice);
        $invoice->load(['student.schoolClass', 'student.section', 'items', 'payments']);

        return view('print.invoice', compact('invoice'));
    }

    private function authorizeInvoice(FeeInvoice $invoice): void
    {
        $user = auth()->user();
        if ($user->hasPermission('fees.manage')) {
            return;
        }

        $studentIds = collect();
        if ($user->student) {
            $studentIds = collect([$user->student->id]);
        } elseif ($user->parentGuardian) {
            $studentIds = $user->parentGuardian->students()->pluck('id');
        }

        abort_unless($studentIds->contains($invoice->student_id), 403);
    }

    public function pay(Request $request, FeeInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,bank,card,online'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->fees->recordPayment($invoice, (float) $data['amount'], $data['method'], $data['notes'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment recorded.');
    }
}
