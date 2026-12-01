<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaInstallButtonsTest extends TestCase
{
    use RefreshDatabase;

    private function assertInstalledAppHidesInstallButtons(string $html): void
    {
        $snippet = strpos($html, "classList.add('pwa-installed')");
        $this->assertNotFalse($snippet, 'Installed-app detection snippet is missing');
        $this->assertNotFalse(strpos($html, 'html.pwa-installed .pwa-install-btn'));
        $this->assertNotFalse(strpos($html, '(display-mode: standalone)'));

        // Must run in <head>, before any install button is drawn
        $this->assertLessThan(strpos($html, '</head>'), $snippet);
        $firstButton = strpos($html, 'pwa-install-btn', strpos($html, '</head>'));
        if ($firstButton !== false) {
            $this->assertLessThan($firstButton, $snippet);
        }
    }

    public function test_guest_pages_hide_install_buttons_in_installed_app(): void
    {
        foreach ([route('login'), route('password.request'), route('password.otp', ['email' => 'a@b.test'])] as $url) {
            $this->assertInstalledAppHidesInstallButtons($this->get($url)->assertOk()->getContent());
        }
    }

    public function test_app_layout_hides_install_buttons_in_installed_app(): void
    {
        $user = User::factory()->create(['role' => 'IT Admin', 'department' => 'Tech']);

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertInstalledAppHidesInstallButtons($html);
        $this->assertStringContainsString('pwa-install-btn', $html, 'Browser users should still get install buttons');
    }
}
