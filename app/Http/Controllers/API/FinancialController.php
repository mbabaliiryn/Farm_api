<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Invoice;
use Illuminate\Http\Request;

class FinancialController extends Controller
{
    public function transactions(Request $request)
    {
        $query = Transaction::query();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $transactions = $query->orderBy('date', 'desc')->paginate($request->get('limit', 50));

        $income = Transaction::where('type', 'income');
        $expenses = Transaction::where('type', 'expense');

        if ($request->has('start_date') && $request->has('end_date')) {
            $income->whereBetween('date', [$request->start_date, $request->end_date]);
            $expenses->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $summary = [
            'income' => $income->sum('amount'),
            'expenses' => $expenses->sum('amount'),
            'balance' => $income->sum('amount') - $expenses->sum('amount')
        ];

        return response()->json([
            'transactions' => $transactions,
            'summary' => $summary
        ]);
    }

    public function storeTransaction(Request $request)
    {
        $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required',
            'amount' => 'required|numeric',
            'date' => 'required|date'
        ]);

        $transaction = Transaction::create($request->all());
        return response()->json($transaction, 201);
    }

    public function invoices(Request $request)
    {
        $query = Invoice::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $invoices = $query->orderBy('date', 'desc')->get();
        return response()->json($invoices);
    }

    public function storeInvoice(Request $request)
    {
        $request->validate([
            'customer_name' => 'required',
            'items' => 'required|array',
            'subtotal' => 'required|numeric',
            'total' => 'required|numeric'
        ]);

        // Generate invoice number if not provided
        if (!$request->has('invoice_number')) {
            $lastInvoice = Invoice::orderBy('id', 'desc')->first();
            $lastNumber = $lastInvoice ? intval(substr($lastInvoice->invoice_number, 4)) : 0;
            $request->merge(['invoice_number' => 'INV-' . str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT)]);
        }

        $invoice = Invoice::create($request->all());
        return response()->json($invoice, 201);
    }
}

