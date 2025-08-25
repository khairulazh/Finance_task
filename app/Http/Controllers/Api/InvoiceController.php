<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with('items')->paginate(10);
        return response()->json($invoices);
    }

    public function show($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        return response()->json($invoice);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'number' => 'required|string|unique:invoices,number,NULL,id,customer_name,' . $request->customer_name,
            'date' => 'required|date',
            'reference' => 'nullable|string',
            'customer_name' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
            'items.*.unit_price' => 'required|numeric',
            'items.*.quantity' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $invoice = Invoice::create($request->only(['number', 'date', 'reference', 'customer_name']));

        foreach ($request->items as $item) {
            $invoice->items()->create([
                'product_name' => $item['product_name'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'total_amount' => $item['unit_price'] * $item['quantity'],
            ]);
        }

        return response()->json(['message' => 'Invoice created successfully', 'invoice' => $invoice->load('items')], 201);
    }

    public function update(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'number' => [
                'required', 'string',
                Rule::unique('invoices')->ignore($invoice->id)->where(function ($query) use ($request) {
                    return $query->where('customer_name', $request->customer_name);
                })
            ],
            'date' => 'required|date',
            'reference' => 'nullable|string',
            'customer_name' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
            'items.*.unit_price' => 'required|numeric',
            'items.*.quantity' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $invoice->update($request->only(['number', 'date', 'reference', 'customer_name']));

        // Delete old items & replace
        $invoice->items()->delete();

        foreach ($request->items as $item) {
            $invoice->items()->create([
                'product_name' => $item['product_name'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'total_amount' => $item['unit_price'] * $item['quantity'],
            ]);
        }

        return response()->json(['message' => 'Invoice updated successfully', 'invoice' => $invoice->load('items')]);
    }

    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->delete(); // Soft delete

        return response()->json(['message' => 'Invoice deleted successfully']);
    }
}