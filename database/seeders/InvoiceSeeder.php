<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Str;

class InvoiceSeeder extends Seeder
{
    public function run()
    {
        // Create 5 sample invoices
        for ($i = 1; $i <= 5; $i++) {
            $invoice = Invoice::create([
                'number' => 'INV-'.str_pad($i, 4, '0', STR_PAD_LEFT),
                'customer_name' => 'Customer '.$i,
                'date' => now()->subDays(5 - $i)->format('Y-m-d'),
                'reference' => 'REF-'.Str::random(5),
                'subtotal_amount' => 0, // will calculate later
                'gst_amount' => 0,
                'total_amount' => 0
            ]);

            $subtotal = 0;

            // Add 2-4 items per invoice
            $itemsCount = rand(2,4);
            for ($j = 1; $j <= $itemsCount; $j++) {
                $unit_price = rand(10,100);
                $quantity = rand(1,5);
                $total = $unit_price * $quantity;

                $invoice->items()->create([
                    'product_name' => 'Product '.$j,
                    'unit_price' => $unit_price,
                    'quantity' => $quantity,
                    'total_amount' => $total
                ]);

                $subtotal += $total;
            }

            $gst = $subtotal * 0.06;
            $totalAmount = $subtotal + $gst;

            $invoice->update([
                'subtotal_amount' => $subtotal,
                'gst_amount' => $gst,
                'total_amount' => $totalAmount
            ]);
        }
    }
}
