<?php

namespace Tests\Feature;

use App\Models\Activity;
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
    private User $otherStaff;
    private ExpenseCategory $category;
    private ExpenseCategory $otherCategory;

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

        $this->otherStaff = User::factory()->create([
            'role' => 'Staff',
            'department' => 'Tech',
            'supervisor_id' => $this->relatedHod->id,
            'email' => 'other-staff@loops.lk',
        ]);

        $this->category = ExpenseCategory::create([
            'name' => 'Travel',
            'status' => 'active',
        ]);

        $this->otherCategory = ExpenseCategory::create([
            'name' => 'Meals',
            'status' => 'active',
        ]);
    }

    public function test_requester_can_edit_own_request_while_pending_hod_and_changes_are_logged(): void
    {
        $pettyCash = PettyCashRequest::create([
            'user_id' => $this->staff->id,
            'hod_id' => $this->relatedHod->id,
            'department' => 'Tech',
            'job_number' => 'JOB-100',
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

        // Requester sees Edit button on their Petty Cash list, but not admin status select or Delete button
        $staffPage = $this->actingAs($this->staff)->get(route('petty-cash.index'));
        $staffPage->assertOk();
        $staffPage->assertSee("openEditPettyCashModal({$pettyCash->id})", false);
        $staffPage->assertDontSee('id="editStatus"', false);
        $staffPage->assertDontSee('title="Delete Request"', false);

        // Requester also sees Edit button, edit modal, and Pending reference label on the Staff Dashboard
        $staffDashboard = $this->actingAs($this->staff)->get(route('dashboard'));
        $staffDashboard->assertOk();
        $staffDashboard->assertSee("openEditPettyCashModal({$pettyCash->id})", false);
        $staffDashboard->assertSee('id="staffEditPettyCashForm"', false);
        $staffDashboard->assertSee("#{$pettyCash->id} · Pending", false);
        $staffDashboard->assertSee('(Pending Voucher)', false);

        // Requester can update items/notes/job_numbers while pending_hod (status/hod_id cannot be escalated)
        $response = $this->actingAs($this->staff)->put(route('petty-cash.update', $pettyCash), [
            'status' => 'approved', // attempted escalation should be ignored
            'hod_id' => $this->otherHod->id, // should remain unchanged
            'job_numbers' => ['JOB-101', 'JOB-102'],
            'extra_notes' => 'Updated by requester',
            'items' => [
                [
                    'expense_category_id' => $this->otherCategory->id,
                    'amount' => 1200,
                    'description' => 'Updated client lunch',
                ],
                [
                    'expense_category_id' => $this->category->id,
                    'amount' => 300,
                    'description' => 'Parking fee',
                ],
            ],
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pettyCash->refresh();
        $this->assertEquals('pending_hod', $pettyCash->status);
        $this->assertEquals($this->relatedHod->id, $pettyCash->hod_id);
        $this->assertEquals(1500, (float) $pettyCash->total_amount);
        $this->assertEquals('JOB-101, JOB-102', $pettyCash->job_number);
        $this->assertEquals('Updated by requester', $pettyCash->extra_notes);

        // Activity log records attribute changes and item diffs
        $activity = Activity::where('subject_type', PettyCashRequest::class)
            ->where('subject_id', $pettyCash->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($this->staff->id, $activity->user_id);
        $this->assertStringContainsString('Updated petty cash request', $activity->description);
        $this->assertArrayHasKey('job_number', $activity->properties['changes']);
        $this->assertArrayHasKey('extra_notes', $activity->properties['changes']);
        $this->assertNotEmpty($activity->properties['items_diff']);
        $this->assertEquals(1, $activity->properties['items_diff']['modified']);
        $this->assertEquals(1, $activity->properties['items_diff']['added']);
    }

    public function test_related_hod_and_other_users_cannot_edit_pending_hod_request(): void
    {
        $pettyCash = PettyCashRequest::create([
            'user_id' => $this->staff->id,
            'hod_id' => $this->relatedHod->id,
            'department' => 'Tech',
            'total_amount' => 1000,
            'is_iou' => false,
            'status' => 'pending_hod',
        ]);

        PettyCashItem::create([
            'petty_cash_request_id' => $pettyCash->id,
            'expense_category_id' => $this->category->id,
            'amount' => 1000,
            'description' => 'Supplies',
        ]);

        // Related HOD must NOT see Edit button on approvals or all_team view
        $hodPage = $this->actingAs($this->relatedHod)->get(route('petty-cash.index', ['scope' => 'approvals']));
        $hodPage->assertOk();
        $hodPage->assertDontSee("openEditPettyCashModal({$pettyCash->id})", false);

        foreach ([$this->relatedHod, $this->otherHod, $this->otherStaff] as $unauthorizedUser) {
            $res = $this->actingAs($unauthorizedUser)->putJson(route('petty-cash.update', $pettyCash), [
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

    public function test_requester_cannot_edit_after_hod_approval_and_all_actions_appear_in_activity_log(): void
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

        // HOD approval must be saved in Activity Log
        $hodActivity = Activity::where('subject_type', PettyCashRequest::class)
            ->where('subject_id', $pettyCash->id)
            ->where('user_id', $this->relatedHod->id)
            ->first();
        $this->assertNotNull($hodActivity);
        $this->assertStringContainsString('HOD approved', $hodActivity->description);

        // Edit button is no longer visible to requester after HOD approval (both Petty Cash page & Staff Dashboard)
        $staffPage = $this->actingAs($this->staff)->get(route('petty-cash.index'));
        $staffPage->assertOk();
        $staffPage->assertDontSee("openEditPettyCashModal({$pettyCash->id})", false);

        $staffDashboard = $this->actingAs($this->staff)->get(route('dashboard'));
        $staffDashboard->assertOk();
        $staffDashboard->assertDontSee("openEditPettyCashModal({$pettyCash->id})", false);

        // Direct PUT request from requester is rejected after HOD approval
        $updateResponse = $this->actingAs($this->staff)->put(route('petty-cash.update', $pettyCash), [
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

        // Finance Admin CAN still edit after HOD approval and it is logged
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

        $financeActivity = Activity::where('subject_type', PettyCashRequest::class)
            ->where('subject_id', $pettyCash->id)
            ->where('user_id', $this->financeAdmin->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($financeActivity);
        $this->assertStringContainsString('Updated petty cash request', $financeActivity->description);

        // Activity Log UI filters and displays Petty Cash entries cleanly
        $activityPage = $this->actingAs($this->financeAdmin)->get(route('activities.index', ['subject_type' => 'petty_cash']));
        $activityPage->assertOk();
        $activityPage->assertSee('Petty Cash');
        $activityPage->assertSee('Updated petty cash request');
        $activityPage->assertSee('HOD approved');
    }
}
