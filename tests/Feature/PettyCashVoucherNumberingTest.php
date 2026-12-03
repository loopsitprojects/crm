<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\PettyCashItem;
use App\Models\PettyCashRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PettyCashVoucherNumberingTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeAdmin;
    protected User $hod;
    protected User $staff;
    protected ExpenseCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->financeAdmin = User::factory()->create([
            'role' => 'Finance Admin',
            'email' => 'finance@loops.lk',
        ]);

        $this->hod = User::factory()->create([
            'role' => 'HOD',
            'department' => 'Tech',
            'email' => 'hod@loops.lk',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'Staff',
            'department' => 'Tech',
            'supervisor_id' => $this->hod->id,
            'email' => 'staff@loops.lk',
        ]);

        $this->category = ExpenseCategory::create([
            'name' => 'Employee Birthday',
            'status' => 'active',
        ]);
    }

    public function test_category_renamed_to_employee_birthday(): void
    {
        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Employee Birthday',
        ]);
        $this->assertDatabaseMissing('expense_categories', [
            'name' => 'Employee Birthday Cake',
        ]);
    }

    public function test_submitting_petty_cash_request_does_not_generate_voucher_number(): void
    {
        $response = $this->actingAs($this->staff)->post(route('petty-cash.store'), [
            'hod_id' => $this->hod->id,
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 1500,
                    'description' => 'Office tea and coffee',
                ],
            ],
            'is_iou' => 0,
        ]);

        $response->assertRedirect();

        $request = PettyCashRequest::latest('id')->first();
        $this->assertNotNull($request);
        $this->assertNull($request->reference_number, 'Voucher number must be null upon request submission.');
        $this->assertEquals('pending_hod', $request->status);
    }

    public function test_submitting_iou_request_does_not_generate_voucher_number(): void
    {
        $response = $this->actingAs($this->staff)->post(route('petty-cash.store'), [
            'hod_id' => $this->hod->id,
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 5000,
                    'description' => 'Advance for field visit',
                ],
            ],
            'is_iou' => 1,
        ]);

        $response->assertRedirect();

        $request = PettyCashRequest::latest('id')->first();
        $this->assertNotNull($request);
        $this->assertTrue((bool)$request->is_iou);
        $this->assertNull($request->reference_number, 'IOU voucher number must be null upon request submission.');
    }

    public function test_finance_approval_generates_pc_voucher_number_for_standard_petty_cash(): void
    {
        $request = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'department' => 'Tech',
            'total_amount' => 2500,
            'approved_amount' => 2500,
            'is_iou' => 0,
            'status' => 'pending_super_admin',
        ]);

        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $request), [
            'signature' => $dummySig,
        ]);

        $response->assertRedirect();

        $request->refresh();
        $this->assertEquals('approved', $request->status);
        $this->assertNotNull($request->reference_number);
        $year = date('Y');
        $this->assertStringStartsWith("PC-{$year}-", $request->reference_number);
    }

    public function test_finance_approval_generates_iou_voucher_number_starting_with_iou001(): void
    {
        $request1 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'department' => 'Tech',
            'total_amount' => 3000,
            'approved_amount' => 3000,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);

        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response1 = $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $request1), [
            'signature' => $dummySig,
        ]);
        $response1->assertRedirect();

        $request1->refresh();
        $this->assertEquals('iou_issued', $request1->status);
        $this->assertEquals('IOU001', $request1->reference_number);

        // Another staff member submits and gets approved for IOU
        $staff2 = User::factory()->create([
            'role' => 'Staff',
            'department' => 'Tech',
        ]);

        $request2 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $staff2->id,
            'hod_id' => $this->hod->id,
            'department' => 'Tech',
            'total_amount' => 4500,
            'approved_amount' => 4500,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);

        $response2 = $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $request2), [
            'signature' => $dummySig,
        ]);
        $response2->assertRedirect();

        $request2->refresh();
        $this->assertEquals('IOU002', $request2->reference_number);
    }

    public function test_iou_and_pc_sequences_are_completely_separate(): void
    {
        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // 1. Approve standard PC
        $pc1 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 1000,
            'is_iou' => 0,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $pc1), ['signature' => $dummySig]);
        $pc1->refresh();
        $year = date('Y');
        $this->assertEquals("PC-{$year}-0001", $pc1->reference_number);

        // 2. Approve IOU
        $iou1 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 2000,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $iou1), ['signature' => $dummySig]);
        $iou1->refresh();
        $this->assertEquals('IOU001', $iou1->reference_number);

        // 3. Approve another standard PC (must become PC-YYYY-0002, NOT affected by IOU001)
        $staff2 = User::factory()->create(['role' => 'Staff']);
        $pc2 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $staff2->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 1200,
            'is_iou' => 0,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $pc2), ['signature' => $dummySig]);
        $pc2->refresh();
        $this->assertEquals("PC-{$year}-0002", $pc2->reference_number);

        // 4. Approve another IOU (must become IOU002, NOT affected by PC vouchers)
        $staff3 = User::factory()->create(['role' => 'Staff']);
        $iou2 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $staff3->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 3500,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $iou2), ['signature' => $dummySig]);
        $iou2->refresh();
        $this->assertEquals('IOU002', $iou2->reference_number);
    }

    public function test_iou_gets_normal_petty_cash_sequence_only_once_settled(): void
    {
        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $year = date('Y');

        // 1. Existing standard petty cash voucher PC-YYYY-0001
        $pc1 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 1000,
            'is_iou' => 0,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $pc1), ['signature' => $dummySig]);
        $pc1->refresh();
        $this->assertEquals("PC-{$year}-0001", $pc1->reference_number);

        // 2. Approve IOU -> receives IOU001 (NOT PC-YYYY-XXXX yet)
        $iou1 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 3000,
            'approved_amount' => 3000,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);
        $iou1Item = PettyCashItem::create([
            'petty_cash_request_id' => $iou1->id,
            'expense_category_id' => $this->category->id,
            'amount' => 3000,
            'description' => 'Field advance',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $iou1), ['signature' => $dummySig]);
        $iou1->refresh();
        $this->assertEquals('iou_issued', $iou1->status);
        $this->assertEquals('IOU001', $iou1->reference_number);

        // 3. Submit settlement -> still pending_settlement, keeps IOU001 (not settled yet)
        $this->actingAs($this->staff)->post(route('petty-cash.settle', $iou1), [
            'items' => [
                [
                    'id' => $iou1Item->id,
                    'amount' => 2800,
                    'description' => 'Actual expense',
                ],
            ],
        ]);
        $iou1->refresh();
        $this->assertEquals('pending_settlement', $iou1->status);
        $this->assertEquals('IOU001', $iou1->reference_number);

        // 4. Finance approves settlement -> status becomes settled AND gets normal petty cash sequence PC-YYYY-0002
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $iou1), ['signature' => $dummySig]);
        $iou1->refresh();
        $this->assertEquals('settled', $iou1->status);
        $this->assertEquals("PC-{$year}-0002", $iou1->reference_number);
        $this->assertEquals('IOU001', $iou1->iou_number);

        // 5. Subsequent IOU approval must NOT reuse IOU001 (gets IOU002), and subsequent PC gets PC-YYYY-0003
        $staff2 = User::factory()->create(['role' => 'Staff']);
        $iou2 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $staff2->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 2500,
            'is_iou' => 1,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $iou2), ['signature' => $dummySig]);
        $iou2->refresh();
        $this->assertEquals('IOU002', $iou2->reference_number);

        $staff3 = User::factory()->create(['role' => 'Staff']);
        $pc2 = PettyCashRequest::create([
            'reference_number' => null,
            'user_id' => $staff3->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 1500,
            'is_iou' => 0,
            'status' => 'pending_super_admin',
        ]);
        $this->actingAs($this->financeAdmin)->post(route('petty-cash.adminApprove', $pc2), ['signature' => $dummySig]);
        $pc2->refresh();
        $this->assertEquals("PC-{$year}-0003", $pc2->reference_number);
    }

    public function test_admin_updating_iou_to_settled_assigns_normal_petty_cash_number_sequence(): void
    {
        $year = date('Y');

        $iou = PettyCashRequest::create([
            'reference_number' => 'IOU001',
            'iou_number' => 'IOU001',
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 4000,
            'approved_amount' => 4000,
            'is_iou' => 1,
            'status' => 'pending_settlement',
        ]);

        $response = $this->actingAs($this->financeAdmin)->put(route('petty-cash.update', $iou), [
            'status' => 'settled',
            'is_iou' => 1,
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 4000,
                    'description' => 'Settled expense',
                ],
            ],
        ]);
        $response->assertRedirect();

        $iou->refresh();
        $this->assertEquals('settled', $iou->status);
        $this->assertEquals("PC-{$year}-0001", $iou->reference_number);
        $this->assertEquals('IOU001', $iou->iou_number);
    }

    public function test_only_it_admin_sees_and_can_edit_petty_cash_reference_number(): void
    {
        $itAdmin = User::factory()->create([
            'role' => 'IT Admin',
            'email' => 'itadmin@loops.lk',
        ]);
        $management = User::factory()->create([
            'role' => 'Management',
            'email' => 'mgmt@loops.lk',
        ]);

        // IT Admin sees editable reference_number input in edit modal
        $itPage = $this->actingAs($itAdmin)->get(route('petty-cash.index'));
        $itPage->assertOk();
        $itPage->assertSee('name="reference_number"', false);

        // Finance Admin and Management do NOT see editable reference_number input
        foreach ([$this->financeAdmin, $management] as $nonItUser) {
            $page = $this->actingAs($nonItUser)->get(route('petty-cash.index'));
            $page->assertOk();
            $page->assertDontSee('name="reference_number"', false);
        }

        $pc1 = PettyCashRequest::create([
            'reference_number' => 'PC-2026-0001',
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 1500,
            'is_iou' => 0,
            'status' => 'approved',
        ]);

        $pc2 = PettyCashRequest::create([
            'reference_number' => 'PC-2026-0002',
            'user_id' => $this->staff->id,
            'hod_id' => $this->hod->id,
            'total_amount' => 2500,
            'is_iou' => 0,
            'status' => 'approved',
        ]);

        $basePayload = [
            'status' => 'approved',
            'is_iou' => 0,
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 1500,
                    'description' => 'Updated item',
                ],
            ],
        ];

        // Non-IT Admin attempting to spoof reference_number cannot change it
        $this->actingAs($this->financeAdmin)->put(route('petty-cash.update', $pc1), array_merge($basePayload, [
            'reference_number' => 'PC-2026-8888',
        ]))->assertRedirect();
        $this->assertEquals('PC-2026-0001', $pc1->fresh()->reference_number);

        // Duplicate reference number fails validation for IT Admin
        $dupResponse = $this->actingAs($itAdmin)->put(route('petty-cash.update', $pc1), array_merge($basePayload, [
            'reference_number' => 'PC-2026-0002',
        ]));
        $dupResponse->assertSessionHasErrors('reference_number');
        $this->assertEquals('PC-2026-0001', $pc1->fresh()->reference_number);

        // IT Admin can update reference_number cleanly
        $okResponse = $this->actingAs($itAdmin)->put(route('petty-cash.update', $pc1), array_merge($basePayload, [
            'reference_number' => 'PC-2026-0099',
        ]));
        $okResponse->assertSessionHasNoErrors();
        $okResponse->assertRedirect();
        $this->assertEquals('PC-2026-0099', $pc1->fresh()->reference_number);
    }
}
