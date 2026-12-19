<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class InvoiceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:invoices.view', only: ['index', 'show', 'pdf']),
            new Middleware('permission:invoices.create', only: ['store']),
            new Middleware('permission:payments.create', only: ['storePayment']),
        ];
    }

    public function index(Request $request)
    {
        $invoices = Invoice::with('customer')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%$t%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$t%"))))
            ->when($request->status === 'overdue', fn ($q) => $q->outstanding()->whereDate('due_date', '<', today()))
            ->when($request->status && $request->status !== 'overdue', fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(10)->withQueryString();

        $outstanding = Invoice::outstanding()->sum(DB::raw('total - paid_amount'));
        $overdueCount = Invoice::outstanding()->whereDate('due_date', '<', today())->count();

        return view('invoices.index', compact('invoices', 'outstanding', 'overdueCount'));
    }

    public function store(Order $order, InvoiceService $service)
    {
        try {
            $invoice = $service->create($order);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice created.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['order.items', 'customer', 'payments.user']);

        return view('invoices.show', compact('invoice'));
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['order.items', 'customer', 'payments']);
        $company = DB::table('settings')->pluck('value', 'key')->all();

        return Pdf::loadView('invoices.pdf', compact('invoice', 'company'))
            ->setPaper('a4')
            ->download($invoice->invoice_number . '.pdf');
    }

    public function storePayment(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(['cash', 'card', 'bank_transfer', 'online'])],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->addPayment($invoice, (float) $data['amount'], $data['method'], $data['reference'] ?? null, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment recorded.');
    }
}
