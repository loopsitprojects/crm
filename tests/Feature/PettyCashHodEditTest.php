<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\PettyCashItem;
use App\Models\PettyCashRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PettyCashHodEditTest extends TestCase
{
    use RefreshDatabase;

    private User $financeAdmin;
    private User $relatedHod;
    private User $otherHod;
    private User $staff;
    private ExpenseCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->financeAdmin = User::factory()->create([
            'role' => 'Finance Admin',
            'email' => 'finance@loops.lk',
        ]);

        $this->relatedHod = User::factory()->create([
            'role' => 'HOD',
            'department' => 'Tech',
            'email' => 'tech-hod@loops.lk',
        ]);

        $this->otherHod = User::factory()->create([
            'role' => 'HOD',
            'department' => 'Creative',
            'email' => 'creative-hod@loops.lk',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'Staff',
            'department' => 'Tech',
            'supervisor_id' => $this->relatedHod->id,
            'email' => 'staff@loops.lk',
        ]);

        $this->category = ExpenseCategory::create([
            'name' => 'Travel',
            'status' => 'active',
        ]);
    }

    public function test_related_hod_can_see_edit_button_and_edit_request_while_pending_hod(): void
    {
        $pettyCash = PettyCashRequest::create([
            'user_id' => $this->staff->id,
            'hod_id' => $this->relatedHod->id,
            'department' => 'Tech',
            'total_amount' => 1500,
            'is_iou' => false,
            'status' => 'pending_hod',
            'extra_notes' => 'Initial note',
        ]);

        PettyCashItem::create([
            'petty_cash_request_id' => $pettyCash->id,
            'expense_category_id' => $this->category->id,
            'amount' => 1500,
            'description' => 'Taxi fare',
        ]);

        // Related HOD sees Edit button on approvals list
        $hodPage = $this->actingAs($this->relatedHod)->get(route('petty-cash.index', ['scope' => 'approvals']));
        $hodPage->assertOk();
        $hodPage->assertSee("openEditPettyCashModal({$pettyCash->id})", false);
        // HOD must not see admin-only status dropdown or Delete button
        $hodPage->assertDontSee('id="editStatus"', false);
        $hodPage->assertDontSee('title="Delete Request"', false);

        // Related HOD can update items/notes/job_numbers while pending_hod (status cannot be escalated)
        $response = $this->actingAs($this->relatedHod)->put(route('petty-cash.update', $pettyCash), [
            'status' => 'approved', // attempted escalation should be ignored
            'hod_id' => $this->otherHod->id, // should remain unchanged
            'extra_notes' => 'Verified by HOD',
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 1200,
                    'description' => 'Adjusted taxi fare',
                ],
            ],
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pettyCash->refresh();
        $this->assertEquals('pending_hod', $pettyCash->status);
        $this->assertEquals($this->relatedHod->id, $pettyCash->hod_id);
        $this->assertEquals(1200, (float) $pettyCash->total_amount);
        $this->assertEquals('Verified by HOD', $pettyCash->extra_notes);
    }

    public function test_related_hod_cannot_edit_request_after_hod_approval(): void
    {
        $pettyCash = PettyCashRequest::create([
            'user_id' => $this->staff->id,
            'hod_id' => $this->relatedHod->id,
            'department' => 'Tech',
            'total_amount' => 2000,
            'is_iou' => false,
            'status' => 'pending_hod',
        ]);

        PettyCashItem::create([
            'petty_cash_request_id' => $pettyCash->id,
            'expense_category_id' => $this->category->id,
            'amount' => 2000,
            'description' => 'Lunch meeting',
        ]);

        // HOD approves -> status moves to pending_super_admin
        $this->actingAs($this->relatedHod)->post(route('petty-cash.hodApprove', $pettyCash))->assertRedirect();
        $pettyCash->refresh();
        $this->assertEquals('pending_super_admin', $pettyCash->status);

        // Edit button is no longer visible to HOD in all_team view
        $hodPage = $this->actingAs($this->relatedHod)->get(route('petty-cash.index', ['scope' => 'all_team']));
        $hodPage->assertOk();
        $hodPage->assertDontSee("openEditPettyCashModal({$pettyCash->id})", false);

        // Direct PUT request from HOD is rejected
        $updateResponse = $this->actingAs($this->relatedHod)->put(route('petty-cash.update', $pettyCash), [
            'extra_notes' => 'Should not update',
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 9999,
                    'description' => 'Tampered',
                ],
            ],
        ]);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('error');

        $this->assertEquals(2000, (float) $pettyCash->fresh()->total_amount);

        // Finance Admin CAN still edit after HOD approval
        $financeResponse = $this->actingAs($this->financeAdmin)->put(route('petty-cash.update', $pettyCash), [
            'hod_id' => $this->relatedHod->id,
            'status' => 'pending_super_admin',
            'extra_notes' => 'Finance verified',
            'items' => [
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 1800,
                    'description' => 'Adjusted by Finance',
                ],
            ],
        ]);
        $financeResponse->assertRedirect();
        $financeResponse->assertSessionHas('success');
        $this->assertEquals(1800, (float) $pettyCash->fresh()->total_amount);
    }

    public function test_unrelated_hod_and_requester_cannot_edit_pending_hod_request(): void
    {
        $pettyCash = PettyCashRequest::create([
            'user_id' => $this->staff->id,
            'hod_id' => $this->relatedHod->id,
            'department' => 'Tech',
            'total_amount' => 1000,
            'is_iou' => false,
            'status' => 'pending_hod',
        ]);

        foreach ([$this->otherHod, $this->staff] as $user) {
            $res = $this->actingAs($user)->putJson(route('petty-cash.update', $pettyCash), [
                'items' => [
                    [
                        'expense_category_id' => $this->category->id,
                        'amount' => 5000,
                        'description' => 'Unauthorized',
                    ],
                ],
            ]);
            $res->assertForbidden();
        }

        $this->assertEquals(1000, (float) $pettyCash->fresh()->total_amount);
    }
}
