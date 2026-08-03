<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Models\Core\Transaction;
use App\Models\Core\Invoice;
use Illuminate\Http\Request;

class FinancialController extends Controller
{
    /**
     * List transactions with summary
     *
     * Returns a paginated list of transactions and a summary including income, expenses, and balance.
     *
     * @group Financial Management
     * @queryParam type string Filter by transaction type (income or expense). Example: income
     * @queryParam category string Filter by transaction category. Example: sales
     * @queryParam start_date date Filter transactions from this date. Example: 2025-10-01
     * @queryParam end_date date Filter transactions up to this date. Example: 2025-10-31
     * @queryParam limit integer Number of transactions per page. Default: 50
     *
     * @response 200 {
     *   "transactions": [
     *     {
     *       "id": 1,
     *       "type": "income",
     *       "category": "sales",
     *       "amount": 1000,
     *       "date": "2025-10-06"
     *     }
     *   ],
     *   "summary": {
     *     "income": 5000,
     *     "expenses": 2000,
     *     "balance": 3000
     *   }
     * }
     */
    public function transactions(Request $request)
    {
        $user = auth()->user();
        $query = Transaction::where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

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

    /**
     * Store a transaction
     *
     * Adds a new financial transaction.
     *
     * @group Financial Management
     * @bodyParam type string required Type of transaction. Must be either income or expense. Example: income
     * @bodyParam category string required Transaction category. Example: sales
     * @bodyParam amount numeric required Transaction amount. Example: 1000
     * @bodyParam date date required Transaction date. Example: 2025-10-06
     *
     * @response 201 {
     *   "id": 1,
     *   "type": "income",
     *   "category": "sales",
     *   "amount": 1000,
     *   "date": "2025-10-06"
     * }
     */
    public function storeTransaction(Request $request)
    {
        $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'date' => 'required|date'
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $transaction = Transaction::create($data);
        return response()->json($transaction, 201);
    }

    /**
     * List invoices
     *
     * Returns a list of invoices, optionally filtered by status or date range.
     *
     * @group Financial Management
     * @queryParam status string Filter by invoice status. Example: paid
     * @queryParam start_date date Filter invoices from this date. Example: 2025-10-01
     * @queryParam end_date date Filter invoices up to this date. Example: 2025-10-31
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "invoice_number": "INV-000001",
     *     "customer_name": "John Doe",
     *     "items": [{"name": "Feed", "quantity": 10, "price": 50}],
     *     "subtotal": 500,
     *     "total": 500,
     *     "status": "paid",
     *     "date": "2025-10-06"
     *   }
     * ]
     */
    public function invoices(Request $request)
    {
        $user = auth()->user();
        $query = Invoice::where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $invoices = $query->orderBy('date', 'desc')->get();
        return response()->json($invoices);
    }

    /**
     * Store an invoice
     *
     * Creates a new invoice record.
     *
     * @group Financial Management
     * @bodyParam customer_name string required Customer name. Example: John Doe
     * @bodyParam items array required List of items in the invoice. Example: [{"name": "Feed", "quantity": 10, "price": 50}]
     * @bodyParam subtotal numeric required Subtotal amount. Example: 500
     * @bodyParam total numeric required Total amount. Example: 500
     * @bodyParam invoice_number string Optional invoice number. Auto-generated if not provided. Example: INV-000001
     *
     * @response 201 {
     *   "id": 1,
     *   "invoice_number": "INV-000001",
     *   "customer_name": "John Doe",
     *   "items": [{"name": "Feed", "quantity": 10, "price": 50}],
     *   "subtotal": 500,
     *   "total": 500,
     *   "status": "pending",
     *   "date": "2025-10-06"
     * }
     */
    public function storeInvoice(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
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

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $invoice = Invoice::create($data);
        return response()->json($invoice, 201);
    }
}
