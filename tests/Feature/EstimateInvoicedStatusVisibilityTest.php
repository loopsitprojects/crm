<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Estimate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstimateInvoicedStatusVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $itAdmin;
    private User $financeAdmin;
    private User $management;
    private User $hod;
    private User $manager;
    private Estimate $estimate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->itAdmin = User::factory()->create([
            'name' => 'IT Admin',
            'email' => 'it@loops.com',
            'role' => 'IT Admin',
        ]);

        $this->financeAdmin = User::factory()->create([
            'name' => 'Finance Admin',
            'email' => 'finance@loops.com',
            'role' => 'Finance Admin',
        ]);

        $this->management = User::factory()->create([
            'name' => 'Management User',
            'email' => 'mgmt@loops.com',
            'role' => 'Management',
        ]);

        $this->hod = User::factory()->create([
            'name' => 'Creative HOD',
            'email' => 'hod@loops.com',
            'role' => 'HOD',
            'department' => 'Creative',
        ]);

        $this->manager = User::factory()->create([
            'name' => 'Creative Manager',
            'email' => 'manager@loops.com',
            'role' => 'Manager',
            'department' => 'Creative',
            'supervisor_id' => $this->hod->id,
        ]);

        $customer = Customer::create([
            'name' => 'Softlogic Life Insurance PLC',
            'email' => 'billing@softlogic.lk',
            'brand' => 'Softlogic Life',
        ]);

        $this->estimate = Estimate::create([
            'customer_id' => $customer->id,
            'user_id' => $this->manager->id,
            'reference_number' => 'EST/2026/0686',
            'brand_name' => 'Softlogic Life',
            'currency' => 'LKR',
            'total_amount' => 36307.69,
            'status' => 'draft',
            'date' => '2026-12-02',
        ]);
    }

    public function test_only_it_admin_sees_invoiced_option_in_estimate_dropdown(): void
    {
        // IT Admin sees Invoiced option
        $itResponse = $this->actingAs($this->itAdmin)->get(route('estimates.index'));
        $itResponse->assertOk();
        $itResponse->assertSee('<option value="invoiced"', false);

        // Finance Admin, Management, HOD, Manager do NOT see Invoiced option
        foreach ([$this->financeAdmin, $this->management, $this->hod, $this->manager] as $user) {
            $response = $this->actingAs($user)->get(route('estimates.index'));
            $response->assertOk();
            $response->assertDontSee('<option value="invoiced"', false);
        }
    }

    public function test_only_it_admin_can_manually_change_estimate_status_to_invoiced(): void
    {
        foreach ([$this->financeAdmin, $this->management, $this->hod, $this->manager] as $user) {
            $response = $this->actingAs($user)->post(route('estimates.updateStatus', $this->estimate), [
                'status' => 'invoiced',
            ]);
            $response->assertSessionHas('error');
            $this->assertEquals('draft', $this->estimate->fresh()->status);
        }

        $itResponse = $this->actingAs($this->itAdmin)->post(route('estimates.updateStatus', $this->estimate), [
            'status' => 'invoiced',
        ]);
        $itResponse->assertRedirect(route('invoices.invoiced'));
        $this->assertEquals('invoiced', $this->estimate->fresh()->status);
    }
}
