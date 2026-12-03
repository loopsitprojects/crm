<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceOrderingTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Customer $customer;
    private Estimate $estimate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@loops.com',
            'role' => 'Super Admin',
        ]);

        $this->customer = Customer::create([
            'name' => 'Orion Development (Pvt) Ltd',
            'email' => 'finance@orion.com',
            'brand' => 'ORION CITY',
        ]);

        $this->estimate = Estimate::create([
            'customer_id' => $this->customer->id,
            'reference_number' => 'EST-ORD-001',
            'brand_name' => 'ORION CITY',
            'currency' => 'LKR',
            'total_amount' => 100000,
            'status' => 'invoiced',
            'date' => '2026-11-30',
        ]);
    }

    public function test_invoices_index_orders_descending_by_invoice_number_even_when_created_out_of_order(): void
    {
        $numbersInCreationOrder = [
            '26NOV_LDSL_00378',
            '26NOV_LDSL_00379',
            '26NOV_LDSL_00384',
            '26NOV_LDSL_00385',
            '26NOV_LDSL_00377', // Newer ID / created_at than 00385
        ];

        foreach ($numbersInCreationOrder as $idx => $number) {
            $invoice = Invoice::create([
                'quotation_id' => $this->estimate->id,
                'customer_id' => $this->customer->id,
                'invoice_number' => $number,
                'brand_name' => 'ORION CITY',
                'date' => '2026-11-30',
                'due_date' => '2026-12-30',
                'total_amount' => 100000,
                'status' => 'unpaid',
                'is_proforma' => false,
            ]);
            $invoice->timestamps = false;
            $invoice->created_at = now()->addMinutes($idx);
            $invoice->save();
        }

        $response = $this->actingAs($this->superAdmin)->get(route('invoices.index'));
        $response->assertOk();

        $response->assertSeeInOrder([
            '26NOV_LDSL_00385',
            '26NOV_LDSL_00384',
            '26NOV_LDSL_00379',
            '26NOV_LDSL_00378',
            '26NOV_LDSL_00377',
        ]);
    }

    public function test_proforma_index_orders_descending_by_proforma_number(): void
    {
        foreach (['PROINV_26_0318', 'PROINV_26_0320', 'PROINV_26_0319'] as $idx => $number) {
            $invoice = Invoice::create([
                'quotation_id' => $this->estimate->id,
                'customer_id' => $this->customer->id,
                'invoice_number' => $number,
                'brand_name' => 'ORION CITY',
                'date' => '2026-11-30',
                'due_date' => '2026-12-30',
                'total_amount' => 100000,
                'status' => 'unpaid',
                'is_proforma' => true,
            ]);
            $invoice->timestamps = false;
            $invoice->created_at = now()->addMinutes($idx);
            $invoice->save();
        }

        $response = $this->actingAs($this->superAdmin)->get(route('invoices.proforma'));
        $response->assertOk();

        $response->assertSeeInOrder([
            'PROINV_26_0320',
            'PROINV_26_0319',
            'PROINV_26_0318',
        ]);
    }

    public function test_next_ldsl_invoice_number_uses_highest_sequence_rather_than_latest_row_id(): void
    {
        Invoice::create([
            'quotation_id' => $this->estimate->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => '26NOV_LDSL_00385',
            'date' => '2026-11-30',
            'due_date' => '2026-12-30',
            'total_amount' => 100000,
            'status' => 'unpaid',
            'is_proforma' => false,
        ]);

        // Simulate latest row having an older gap invoice number assigned
        Invoice::create([
            'quotation_id' => $this->estimate->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => '26NOV_LDSL_00377',
            'date' => '2026-11-30',
            'due_date' => '2026-12-30',
            'total_amount' => 100000,
            'status' => 'unpaid',
            'is_proforma' => false,
        ]);

        $this->assertEquals('26NOV_LDSL_00386', Invoice::nextLdslInvoiceNumber('2026-11-30'));
    }

    public function test_invoice_show_and_edit_display_date_of_supply_instead_of_date_of_delivery(): void
    {
        $invoice = Invoice::create([
            'quotation_id' => $this->estimate->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => '26NOV_LDSL_00386',
            'date' => '2026-11-30',
            'due_date' => '2026-12-30',
            'date_of_delivery' => '2026-11-29',
            'place_of_supply' => 'Colombo',
            'total_amount' => 100000,
            'status' => 'unpaid',
            'is_proforma' => false,
        ]);

        $showResponse = $this->actingAs($this->superAdmin)->get(route('invoices.show', $invoice));
        $showResponse->assertOk();
        $showResponse->assertSee('Date of Supply:');
        $showResponse->assertDontSee('Date of Delivery:');

        $editResponse = $this->actingAs($this->superAdmin)->get(route('invoices.edit', $invoice));
        $editResponse->assertOk();
        $editResponse->assertSee('Date of Supply');
        $editResponse->assertDontSee('Date of Delivery');
    }
}
