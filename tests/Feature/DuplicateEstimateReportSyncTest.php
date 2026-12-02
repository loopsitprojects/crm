<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Deal;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateEstimateReportSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $oldCustomer;
    private Customer $newCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@loops.com',
            'role' => 'Super Admin',
            'department' => 'Creative',
        ]);

        $this->oldCustomer = Customer::create([
            'name' => 'Old Legacy Client Ltd',
            'brand' => 'OldBrand',
            'email' => 'old@client.com',
            'phone' => '0111111111',
            'customer_tax_number' => 'TIN-OLD-111',
        ]);

        $this->newCustomer = Customer::create([
            'name' => 'New Updated Client PLC',
            'brand' => 'NewBrand',
            'email' => 'new@client.com',
            'phone' => '0119999999',
            'customer_tax_number' => 'TIN-NEW-999',
        ]);
    }

    public function test_updating_duplicated_estimate_customer_syncs_deal_proforma_and_all_reports(): void
    {
        $originalDeal = Deal::create([
            'title' => 'Original Campaign',
            'customer_id' => $this->oldCustomer->id,
            'user_id' => $this->admin->id,
            'customer_name' => $this->oldCustomer->name,
            'customer_email' => $this->oldCustomer->email,
            'customer_phone' => $this->oldCustomer->phone,
            'revenue' => 100000,
            'contribution' => 100000,
            'currency' => 'LKR',
            'stage' => 'Working on pitch',
            'close_date' => now()->toDateString(),
        ]);

        $originalEstimate = Estimate::create([
            'customer_id' => $this->oldCustomer->id,
            'user_id' => $this->admin->id,
            'deal_id' => $originalDeal->id,
            'brand_name' => 'OldBrand',
            'reference_number' => 'EST-ORIG-001',
            'date' => now()->toDateString(),
            'total_amount' => 100000,
            'status' => 'draft',
            'currency' => 'LKR',
            'heading' => 'Original Campaign',
            'proforma_invoice' => 'yes',
        ]);

        $originalEstimate->items()->create([
            'description' => 'Creative Services',
            'quantity' => 1,
            'unit_price' => 100000,
            'amount' => 100000,
            'vat_amount' => 0,
            'sscl_amount' => 0,
            'total_with_vat' => 100000,
            'position' => 0,
            'department' => 'Creative',
            'revenue_category' => 'Retainer',
        ]);

        // Step 1: Duplicate the estimate
        $dupResponse = $this->actingAs($this->admin)->post(route('estimates.duplicate', $originalEstimate->id));
        $dupResponse->assertRedirect();

        $duplicatedEstimate = Estimate::where('id', '!=', $originalEstimate->id)->latest('id')->first();
        $this->assertNotNull($duplicatedEstimate);
        $this->assertTrue($duplicatedEstimate->is_duplicated);
        $this->assertEquals($this->oldCustomer->id, $duplicatedEstimate->customer_id);
        $this->assertEquals($this->oldCustomer->id, $duplicatedEstimate->deal->customer_id);

        // Create an existing proforma invoice for the duplicated estimate (simulating saving once before customer edit)
        $proforma = Invoice::create([
            'quotation_id' => $duplicatedEstimate->id,
            'customer_id' => $this->oldCustomer->id,
            'invoice_number' => 'PROINV_26_9991',
            'date' => now()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
            'total_amount' => 100000,
            'status' => 'unpaid',
            'is_proforma' => true,
        ]);

        // Step 2: Change the customer on the duplicated estimate and save
        $updateResponse = $this->actingAs($this->admin)->put(route('estimates.update', $duplicatedEstimate->id), [
            'customer_id' => $this->newCustomer->id,
            'brand_name' => 'NewBrand',
            'date' => now()->toDateString(),
            'currency' => 'USD',
            'heading' => 'Updated Duplicated Campaign',
            'proforma_invoice' => 'yes',
            'items' => [
                [
                    'description' => 'Updated Services',
                    'quantity' => 1,
                    'unit_price' => 150000,
                    'position' => 0,
                    'department' => 'Creative',
                    'revenue_category' => 'Retainer',
                ],
            ],
        ]);
        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertRedirect(route('estimates.show', $duplicatedEstimate->id));

        $duplicatedEstimate->refresh();
        $duplicatedDeal = $duplicatedEstimate->deal->fresh();
        $proforma->refresh();

        // Linked deal & proforma must now reflect the new customer and updated heading
        $this->assertEquals($this->newCustomer->id, $duplicatedEstimate->customer_id);
        $this->assertEquals($this->newCustomer->id, $duplicatedDeal->customer_id);
        $this->assertEquals($this->newCustomer->name, $duplicatedDeal->customer_name);
        $this->assertEquals($this->newCustomer->email, $duplicatedDeal->customer_email);
        $this->assertEquals($this->newCustomer->phone, $duplicatedDeal->customer_phone);
        $this->assertEquals('USD', $duplicatedDeal->currency);
        $this->assertEquals('Updated Duplicated Campaign', $duplicatedDeal->title);
        $this->assertEquals($this->newCustomer->id, $proforma->customer_id);

        // Step 3: Verify Reports UI & all CSV downloads show the updated customer
        $indexResponse = $this->actingAs($this->admin)->get(route('reports.index', [
            'customer_name' => $this->newCustomer->name,
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertSee($duplicatedEstimate->reference_number);
        $indexResponse->assertSee($this->newCustomer->name);
        $indexResponse->assertSee('TIN-NEW-999');

        foreach (['detailed', 'deals', 'estimates', 'proforma_invoices'] as $type) {
            $exportResponse = $this->actingAs($this->admin)->get(route('reports.export', [
                'type' => $type,
                'scope' => 'all',
            ]));
            $exportResponse->assertOk();
            $csvContent = $exportResponse->streamedContent();

            $matchingLines = array_values(array_filter(
                explode("\n", trim($csvContent)),
                fn ($line) => str_contains($line, $duplicatedEstimate->reference_number)
                    || str_contains($line, $duplicatedDeal->job_number)
                    || str_contains($line, $proforma->invoice_number)
            ));

            $this->assertNotEmpty($matchingLines, "Expected row for duplicated record in {$type} CSV export.");
            foreach ($matchingLines as $line) {
                $this->assertStringContainsString($this->newCustomer->name, $line, "CSV type {$type} should show new customer name.");
                $this->assertStringNotContainsString($this->oldCustomer->name, $line, "CSV type {$type} must not show old customer name.");
            }
        }
    }

    public function test_detailed_report_shows_estimate_customer_even_if_deal_customer_was_out_of_sync(): void
    {
        $deal = Deal::create([
            'title' => 'Out Of Sync Deal',
            'customer_id' => $this->oldCustomer->id,
            'user_id' => $this->admin->id,
            'customer_name' => $this->oldCustomer->name,
            'revenue' => 50000,
            'contribution' => 50000,
            'currency' => 'LKR',
            'stage' => 'Working on pitch',
            'close_date' => now()->toDateString(),
        ]);

        $estimate = Estimate::create([
            'customer_id' => $this->newCustomer->id,
            'user_id' => $this->admin->id,
            'deal_id' => $deal->id,
            'brand_name' => 'NewBrand',
            'reference_number' => 'EST-SYNC-999',
            'date' => now()->toDateString(),
            'total_amount' => 50000,
            'status' => 'draft',
            'currency' => 'USD',
            'is_duplicated' => true,
        ]);

        $estimate->items()->create([
            'description' => 'Service',
            'quantity' => 1,
            'unit_price' => 50000,
            'amount' => 50000,
            'vat_amount' => 0,
            'sscl_amount' => 0,
            'total_with_vat' => 50000,
            'position' => 0,
            'department' => 'Creative',
            'revenue_category' => 'Retainer',
        ]);

        foreach (['detailed', 'deals'] as $reportType) {
            $exportResponse = $this->actingAs($this->admin)->get(route('reports.export', [
                'type' => $reportType,
                'scope' => 'filtered',
                'customer_name' => $this->newCustomer->name,
            ]));
            $exportResponse->assertOk();
            $csvContent = $exportResponse->streamedContent();

            $this->assertStringContainsString($this->newCustomer->name, $csvContent);
            $this->assertStringNotContainsString($this->oldCustomer->name, $csvContent);
            if ($reportType === 'detailed') {
                $this->assertStringContainsString('EST-SYNC-999', $csvContent);
                $this->assertStringContainsString('TIN-NEW-999', $csvContent);
            } else {
                $this->assertStringContainsString($deal->job_number, $csvContent);
            }
        }
    }
}
