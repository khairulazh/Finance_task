<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    const GST_RATE = 0.06;

    public function index()
    {
        return Invoice::with('items')->paginate(10);
    }

    public function store(Request $request)
    {
        $request->validate([
            'number' => 'required|unique:invoices,number',
            'customer_name' => 'required|string',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $subtotal = 0;
        foreach ($request->items as $item) {
            $subtotal += $item['unit_price'] * $item['quantity'];
        }
        $gst = $subtotal * self::GST_RATE;
        $total = $subtotal + $gst;

        $invoice = Invoice::create([
            'number' => $request->number,
            'customer_name' => $request->customer_name,
            'date' => $request->date,
            'reference' => $request->reference,
            'subtotal_amount' => $subtotal,
            'gst_amount' => $gst,
            'total_amount' => $total,
        ]);

        foreach ($request->items as $item) {
            $invoice->items()->create([
                'product_name' => $item['product_name'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'total_amount' => $item['unit_price'] * $item['quantity']
            ]);
        }

        return response()->json($invoice->load('items'), 201);
    }

    public function show($id)
    {
        return Invoice::with('items')->findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);

        $request->validate([
            'customer_name' => 'required|string',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $subtotal = 0;
        foreach ($request->items as $item) {
            $subtotal += $item['unit_price'] * $item['quantity'];
        }
        $gst = $subtotal * self::GST_RATE;
        $total = $subtotal + $gst;

        $invoice->update([
            'customer_name' => $request->customer_name,
            'date' => $request->date,
            'reference' => $request->reference,
            'subtotal_amount' => $subtotal,
            'gst_amount' => $gst,
            'total_amount' => $total,
        ]);

        $invoice->items()->delete();
        foreach ($request->items as $item) {
            $invoice->items()->create([
                'product_name' => $item['product_name'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'total_amount' => $item['unit_price'] * $item['quantity']
            ]);
        }

        return response()->json($invoice->load('items'), 200);
    }

    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->delete();
        return response()->json(null, 204);
    }
}
