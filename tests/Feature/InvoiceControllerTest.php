<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_an_invoice()
    {
        $data = [
            'number' => 'INV-1001',
            'date' => '2025-08-23',
            'reference' => 'REF-01',
            'customer_name' => 'Acme Corp',
            'items' => [
                ['product_name' => 'Item A', 'unit_price' => 100, 'quantity' => 2]
            ]
        ];

        $response = $this->postJson('/api/invoices', $data);

        $response->assertStatus(201);
        $response->assertJson([
            'message' => 'Invoice created successfully',
        ]);

        $this->assertDatabaseHas('invoices', ['number' => 'INV-1001']);
        $this->assertDatabaseHas('invoice_items', ['product_name' => 'Item A']);
    }

    /** @test */
    public function it_can_retrieve_an_invoice()
    {
        $invoice = Invoice::factory()->create();
        $invoice->items()->create([
            'product_name' => 'Item A',
            'unit_price' => 100,
            'quantity' => 2,
            'total_amount' => 200
        ]);

        $response = $this->getJson("/api/invoices/{$invoice->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'id', 'number', 'customer_name', 'items' => [
                '*' => ['product_name', 'unit_price', 'quantity', 'total_amount']
            ]
        ]);
    }

    /** @test */
    public function it_can_update_an_invoice()
    {
        $invoice = Invoice::factory()->create();
        $invoice->items()->create([
            'product_name' => 'Item A',
            'unit_price' => 100,
            'quantity' => 2,
            'total_amount' => 200
        ]);

        $updatedData = [
            'number' => 'INV-1002',
            'date' => '2025-08-24',
            'reference' => 'REF-02',
            'customer_name' => 'Acme Corp',
            'items' => [
                ['product_name' => 'Item B', 'unit_price' => 150, 'quantity' => 1]
            ]
        ];

        $response = $this->putJson("/api/invoices/{$invoice->id}", $updatedData);

        $response->assertStatus(200);
        $response->assertJson([
            'message' => 'Invoice updated successfully',
        ]);

        $this->assertDatabaseHas('invoices', ['number' => 'INV-1002']);
        $this->assertDatabaseHas('invoice_items', ['product_name' => 'Item B']);
    }

    /** @test */
    public function it_can_delete_an_invoice()
    {
        $invoice = Invoice::factory()->create();

        $response = $this->deleteJson("/api/invoices/{$invoice->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'message' => 'Invoice deleted successfully'
        ]);

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    /** @test */
    public function it_validates_invoice_creation()
    {
        $data = [
            'number' => '',
            'date' => '',
            'customer_name' => '',
            'items' => []
        ];

        $response = $this->postJson('/api/invoices', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['number', 'date', 'customer_name', 'items']);
    }
}
