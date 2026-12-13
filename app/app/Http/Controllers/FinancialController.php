<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentAdjustmentType;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\Part;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\ShopSetting;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinancialController extends Controller
{
    public function invoicesIndex(): View
    {
        Gate::authorize('viewAny', Invoice::class);

        return view('financial.invoices.index', [
            'invoices' => Invoice::query()->with(['customer', 'jobOrder.vehicle', 'payments', 'adjustments'])->latest()->paginate(15),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function postFromJobOrder(Request $request, JobOrder $jobOrder, BillingService $billing): RedirectResponse
    {
        Gate::authorize('create', Invoice::class);

        $data = $request->validate([
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);

        $invoice = $billing->postInvoiceForJobOrder(
            $jobOrder,
            (float) ($data['discount_amount'] ?? 0),
            $data['due_date'] ?? null,
            $request->user()
        );

        return redirect()->route('invoices.show', $invoice)->with('status', "Invoice {$invoice->invoice_number} posted.");
    }

    public function showInvoice(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'customer',
            'jobOrder.vehicle',
            'items',
            'payments.receiver',
            'payments.adjustments.approver',
            'poster',
        ]);

        return view('financial.invoices.show', [
            'invoice' => $invoice,
            'paymentMethods' => PaymentMethod::cases(),
            'adjustmentTypes' => PaymentAdjustmentType::cases(),
            'idempotencyKey' => (string) Str::uuid(),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function recordPayment(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        Gate::authorize('recordPayment', $invoice);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_type' => ['required', 'in:deposit,payment'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'reference_number' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $billing->recordPayment(
            $invoice,
            (float) $data['amount'],
            PaymentMethod::from($data['method']),
            $data['payment_type'],
            $data['idempotency_key'],
            $data['reference_number'] ?? null,
            $data['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('invoices.show', $invoice)
            ->with('status', "Payment {$payment->payment_number} recorded.");
    }

    public function adjustPayment(Request $request, Invoice $invoice, Payment $payment, BillingService $billing): RedirectResponse
    {
        Gate::authorize('adjustPayment', $invoice);

        if ((int) $payment->invoice_id !== (int) $invoice->id) {
            abort(404);
        }

        $data = $request->validate([
            'adjustment_type' => ['required', Rule::enum(PaymentAdjustmentType::class)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $adj = $billing->adjustPayment(
            $payment,
            PaymentAdjustmentType::from($data['adjustment_type']),
            (float) $data['amount'],
            $data['reason'],
            $request->user()
        );

        return redirect()->route('invoices.show', $invoice)
            ->with('status', "Adjustment {$adj->adjustment_number} recorded.");
    }

    public function voidInvoice(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        Gate::authorize('voidInvoice', $invoice);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $billing->voidInvoice($invoice, $data['reason'], $request->user());

        return redirect()->route('invoices.show', $invoice)->with('status', "Invoice {$invoice->invoice_number} voided.");
    }

    public function expensesIndex(): View
    {
        Gate::authorize('manage-expenses');

        return view('financial.expenses.index', [
            'expenses' => Expense::query()->with('recorder')->latest('expense_date')->paginate(15),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function storeExpense(Request $request, SequenceGenerator $sequences, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-expenses');

        $data = $request->validate([
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:64'],
        ]);

        $expense = Expense::query()->create([
            ...$data,
            'expense_number' => $sequences->next('expenses', 'expense_number', 'EXP'),
            'recorded_by' => $request->user()->id,
        ]);

        $audit->log('expense.recorded', $expense, null, ['amount' => $expense->amount, 'category' => $expense->category], $request->user());

        return redirect()->route('expenses.index')->with('status', "Expense {$expense->expense_number} recorded.");
    }

    public function reports(Request $request): View
    {
        Gate::authorize('view-financial-reports');

        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $invoicedTotal = (float) Invoice::query()
            ->where('status', '!=', InvoiceStatus::Voided->value)
            ->whereBetween('posted_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('grand_total');

        $grossPayments = (float) Payment::query()
            ->whereBetween('paid_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('amount');

        $adjustments = (float) PaymentAdjustment::query()
            ->whereBetween('adjusted_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('amount');

        $expensesTotal = (float) Expense::query()
            ->whereBetween('expense_date', [$from, $to])
            ->sum('amount');

        $openReceivables = Invoice::query()
            ->with(['customer', 'jobOrder.release'])
            ->whereIn('status', [InvoiceStatus::PostedUnpaid->value, InvoiceStatus::PartiallyPaid->value])
            ->get();

        $inventoryValuation = (float) Part::query()
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(on_hand_qty * cost_price), 0) as total_val')
            ->value('total_val');

        return view('financial.reports', [
            'from' => $from,
            'to' => $to,
            'invoicedTotal' => $invoicedTotal,
            'netCollections' => round($grossPayments - $adjustments, 2),
            'adjustments' => $adjustments,
            'expensesTotal' => $expensesTotal,
            'openReceivables' => $openReceivables,
            'inventoryValuation' => $inventoryValuation,
            'settings' => ShopSetting::current(),
        ]);
    }
}
