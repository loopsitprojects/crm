<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Deal;
use App\Models\Estimate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChristmasThemeTest extends TestCase
{
    use RefreshDatabase;

    private User $itAdmin;
    private User $financeAdmin;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->itAdmin = User::factory()->create([
            'email' => 'itadmin@loops.test',
            'role' => 'IT Admin',
            'department' => 'Tech',
        ]);

        $this->financeAdmin = User::factory()->create([
            'email' => 'finance@loops.test',
            'role' => 'Finance Admin',
            'department' => 'Finance',
        ]);

        $this->regularUser = User::factory()->create([
            'email' => 'staff@loops.test',
            'role' => 'Staff',
            'department' => 'Creative',
        ]);
    }

    public function test_it_admin_can_update_christmas_theme_setting(): void
    {
        $response = $this->actingAs($this->itAdmin)
            ->post(route('settings.seasonal-theme.update'), [
                'theme' => 'christmas',
            ]);

        $response->assertRedirect(route('settings.index', ['section' => 'seasonal-theme']));
        $this->assertTrue(Setting::isChristmasTheme());

        // Now turn it off
        $response = $this->actingAs($this->itAdmin)
            ->post(route('settings.seasonal-theme.update'), [
                'theme' => 'none',
            ]);

        $response->assertRedirect(route('settings.index', ['section' => 'seasonal-theme']));
        $this->assertFalse(Setting::isChristmasTheme());
    }

    public function test_it_admin_can_quick_switch_to_christmas_theme_via_ajax(): void
    {
        Setting::set('active_seasonal_theme', 'none', 'theme');
        $this->assertFalse(Setting::isChristmasTheme());

        // Switch to Christmas
        $response = $this->actingAs($this->itAdmin)
            ->postJson(route('settings.seasonal-theme.update'), ['theme' => 'christmas']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'theme' => 'christmas',
            ]);
        $this->assertTrue(Setting::isChristmasTheme());

        // Switch off
        $response = $this->actingAs($this->itAdmin)
            ->postJson(route('settings.seasonal-theme.update'), ['theme' => 'none']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'theme' => 'none',
            ]);
        $this->assertFalse(Setting::isChristmasTheme());
    }

    public function test_it_admin_can_toggle_falling_snow_via_ajax(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');
        Setting::set('christmas_snow_enabled', true, 'theme');
        $this->assertTrue(Setting::isChristmasSnowEnabled());

        // Toggle off
        $response = $this->actingAs($this->itAdmin)
            ->postJson(route('settings.seasonal-theme.toggle-feature'), ['feature' => 'snow']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'enabled' => false,
            ]);
        $this->assertFalse(Setting::isChristmasSnowEnabled());

        // Toggle on
        $response = $this->actingAs($this->itAdmin)
            ->postJson(route('settings.seasonal-theme.toggle-feature'), ['feature' => 'snow']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'enabled' => true,
            ]);
        $this->assertTrue(Setting::isChristmasSnowEnabled());
    }

    public function test_non_it_admin_cannot_update_or_toggle_christmas_theme(): void
    {
        Setting::set('active_seasonal_theme', 'none', 'theme');

        // Finance Admin has general admin privileges, but is not IT Admin
        $response = $this->actingAs($this->financeAdmin)
            ->postJson(route('settings.seasonal-theme.update'), [
                'theme' => 'christmas',
            ]);
        $response->assertForbidden();
        $this->assertFalse(Setting::isChristmasTheme());

        $response = $this->actingAs($this->financeAdmin)
            ->postJson(route('settings.seasonal-theme.toggle-feature'), ['feature' => 'snow']);
        $response->assertForbidden();
        $this->assertFalse(Setting::isChristmasTheme());

        // Regular user is blocked by prevent.staff middleware and redirected to dashboard
        $response = $this->actingAs($this->regularUser)
            ->post(route('settings.seasonal-theme.update'), [
                'theme' => 'christmas',
            ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertFalse(Setting::isChristmasTheme());
    }

    public function test_settings_seasonal_theme_card_renders_quick_actions_cleanly(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        $response = $this->actingAs($this->itAdmin)->get(route('settings.index', ['section' => 'seasonal-theme']));
        $response->assertOk();
        $response->assertSee('Quick Actions:');
        $response->assertSee('Quick Snow Toggle');
        $response->assertSee('Switch to Halloween');
        $response->assertSee('Switch to Christmas');
        $response->assertSee('Turn Off');
    }

    public function test_dashboard_does_not_contain_christmas_settings_controls(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        $response = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $response->assertOk();

        // Must NOT show settings/toggle buttons on dashboard or header
        $response->assertDontSee('Christmas: ON 🎄');
        $response->assertDontSee('Christmas: OFF');
        $response->assertDontSee('Toggle Christmas Theme');
        $response->assertDontSee('Seasonal Theme Settings');

        // But DOES show aesthetic theme decorations
        $response->assertSee('🎄');
        $response->assertSee('images/christmas/sleigh.png');
        $response->assertSee('animate-santa-sleigh');
        $response->assertSee('santaSleighFly');

        // When disabled
        Setting::set('active_seasonal_theme', 'none', 'theme');
        $response = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('Christmas: ON 🎄');
        $response->assertDontSee('Christmas: OFF');
    }

    public function test_dashboard_renders_snow_when_enabled_and_hides_when_disabled(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');
        Setting::set('christmas_snow_enabled', true, 'theme');

        $response = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('id="christmasSnowContainer"', false);
        $response->assertSee('animate-snow-fall', false);

        // When IT admin disables snow in settings
        Setting::set('christmas_snow_enabled', false, 'theme');
        $response = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('id="christmasSnowContainer"', false);

        // When theme is turned off
        Setting::set('active_seasonal_theme', 'none', 'theme');
        Setting::set('christmas_snow_enabled', true, 'theme');
        $response = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('id="christmasSnowContainer"', false);
    }

    public function test_login_screen_renders_christmas_theme_elements(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertSee('images/christmas/login-bg.jpg');
        $response->assertSee('santa hat', false);

        // When disabled
        Setting::set('active_seasonal_theme', 'none', 'theme');
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertDontSee('images/christmas/login-bg.jpg');
        $response->assertDontSee('santa hat', false);
    }

    public function test_password_reset_screens_render_christmas_theme_elements(): void
    {
        // When enabled
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        // 1. Forgot password screen
        $response = $this->get(route('password.request'));
        $response->assertOk();
        $response->assertSee('images/christmas/login-bg.jpg');
        $response->assertSee('santa hat', false);

        // 2. Reset password OTP screen
        $response = $this->get(route('password.otp', ['email' => 'test@loops.test']));
        $response->assertOk();
        $response->assertSee('images/christmas/login-bg.jpg');
        $response->assertSee('santa hat', false);

        // When disabled
        Setting::set('active_seasonal_theme', 'none', 'theme');

        $response = $this->get(route('password.request'));
        $response->assertOk();
        $response->assertDontSee('images/christmas/login-bg.jpg');

        $response = $this->get(route('password.otp', ['email' => 'test@loops.test']));
        $response->assertOk();
        $response->assertDontSee('images/christmas/login-bg.jpg');
    }

    public function test_header_and_sidebar_render_christmas_decorations_on_light_header(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        $response = $this->actingAs($this->itAdmin)->get(route('customers.index'));
        $response->assertOk();
        $response->assertSee('images/christmas/header-garland.png');
        $response->assertSee('images/christmas/sidebar-bottom.png');
        // Header stays light with default dark title text, like the mockup
        $response->assertSee('text-gray-800 truncate flex items-center gap-2', false);
        $response->assertSee('Customers');

        // When disabled
        Setting::set('active_seasonal_theme', 'none', 'theme');
        $response = $this->actingAs($this->itAdmin)->get(route('customers.index'));
        $response->assertOk();
        $response->assertDontSee('images/christmas/header-garland.png');
        $response->assertDontSee('images/christmas/sidebar-bottom.png');
    }

    public function test_estimate_status_change_to_ready_to_invoice_triggers_christmas_celebration(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        $customer = Customer::create([
            'name' => 'Festive Corp',
            'email' => 'festive@example.com',
            'brand' => 'Festive',
        ]);

        $deal = Deal::create([
            'title' => 'Christmas Campaign',
            'customer_id' => $customer->id,
            'user_id' => $this->itAdmin->id,
            'customer_name' => $customer->name,
            'stage' => 'Proposal Sent',
            'revenue' => 50000,
        ]);

        $estimate = Estimate::create([
            'customer_id' => $customer->id,
            'deal_id' => $deal->id,
            'reference_number' => 'EST/2026/0777',
            'brand_name' => 'Festive',
            'currency' => 'LKR',
            'total_amount' => 50000,
            'status' => 'draft',
            'date' => '2026-12-25',
        ]);

        $estimate->items()->create([
            'description' => 'Christmas Gift Hampers',
            'type' => 'item',
            'quantity' => 1,
            'unit_price' => 50000,
            'amount' => 50000,
            'sscl_amount' => 0,
            'vat_amount' => 0,
            'total_with_vat' => 50000,
            'position' => 0,
            'department' => 'Creative',
            'revenue_category' => 'Design',
        ]);

        // When Christmas theme is ON
        $response = $this->actingAs($this->itAdmin)
            ->post(route('estimates.updateStatus', $estimate), [
                'status' => 'ready_to_invoice',
            ]);

        $response->assertRedirect(route('invoices.ready'));
        $response->assertSessionHas('christmas_ready_to_invoice', true);
        $response->assertSessionMissing('halloween_ready_to_invoice');

        $readyPage = $this->actingAs($this->itAdmin)
            ->withSession(['christmas_ready_to_invoice' => true])
            ->get(route('invoices.ready'));

        $readyPage->assertOk();
        $readyPage->assertSee('MERRY CHRISTMAS!');
        $readyPage->assertSee('animate-gift-wiggle');
        $readyPage->assertSee('santa-flight');
        $readyPage->assertSee('Santa flying in his sleigh');
        $readyPage->assertSee('Estimate moved to Ready to Invoice!');

        // When Christmas theme is OFF
        Setting::set('active_seasonal_theme', 'none', 'theme');

        $estimate->update(['status' => 'draft']);

        $responseOff = $this->actingAs($this->itAdmin)
            ->post(route('estimates.updateStatus', $estimate), [
                'status' => 'ready_to_invoice',
            ]);

        $responseOff->assertRedirect(route('invoices.ready'));
        $responseOff->assertSessionMissing('christmas_ready_to_invoice');

        $readyPageOff = $this->actingAs($this->itAdmin)->get(route('invoices.ready'));
        $readyPageOff->assertOk();
        $readyPageOff->assertDontSee('MERRY CHRISTMAS!');
    }

    public function test_staff_dashboard_renders_christmas_theme_elements(): void
    {
        Setting::set('active_seasonal_theme', 'christmas', 'theme');

        // Staff user gets dark green background & themed elements
        $response = $this->actingAs($this->regularUser)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('bg-[#0a1f14]');
        $response->assertSee('bg-[#0d2a1d]/95');
        $response->assertSee('border-emerald-500/30');

        // Non-staff user (IT Admin) does NOT get the staff dark background
        $adminResponse = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $adminResponse->assertOk();
        $adminResponse->assertDontSee('bg-[#0a1f14]');

        // When Christmas theme is OFF
        Setting::set('active_seasonal_theme', 'none', 'theme');
        $responseOff = $this->actingAs($this->regularUser)->get(route('dashboard'));
        $responseOff->assertOk();
        $responseOff->assertDontSee('bg-[#0a1f14]');
        $responseOff->assertDontSee('bg-[#0d2a1d]/95');
    }

    public function test_selecting_one_seasonal_theme_fully_disables_the_other(): void
    {
        // Start with Halloween active
        Setting::set('active_seasonal_theme', 'halloween', 'theme');
        $this->assertTrue(Setting::isHalloweenTheme());
        $this->assertFalse(Setting::isChristmasTheme());

        $halloweenResponse = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $halloweenResponse->assertOk();
        $halloweenResponse->assertSee('🎃');
        $halloweenResponse->assertDontSee('🎄');

        // Switch to Christmas via the shared endpoint
        $response = $this->actingAs($this->itAdmin)
            ->post(route('settings.seasonal-theme.update'), ['theme' => 'christmas']);
        $response->assertRedirect(route('settings.index', ['section' => 'seasonal-theme']));

        $this->assertFalse(Setting::isHalloweenTheme());
        $this->assertTrue(Setting::isChristmasTheme());

        $christmasResponse = $this->actingAs($this->itAdmin)->get(route('dashboard'));
        $christmasResponse->assertOk();
        $christmasResponse->assertSee('🎄');
        $christmasResponse->assertDontSee('🎃');

        // Switching back to Halloween fully disables Christmas again
        $response = $this->actingAs($this->itAdmin)
            ->post(route('settings.seasonal-theme.update'), ['theme' => 'halloween']);
        $response->assertRedirect(route('settings.index', ['section' => 'seasonal-theme']));

        $this->assertTrue(Setting::isHalloweenTheme());
        $this->assertFalse(Setting::isChristmasTheme());
    }
}
