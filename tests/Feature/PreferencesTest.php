<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_preferences_routes(): void
    {
        $this->get('/preferences')->assertRedirect(route('login', [], false));
        $this->put('/preferences')->assertRedirect(route('login', [], false));
    }

    public function test_preferences_page_shows_current_values(): void
    {
        $user = User::factory()->create([
            'theme' => 'dark',
            'font_size' => 'large',
            'default_color' => '#ffeeaa',
        ]);

        $this->actingAs($user)
            ->get('/preferences')
            ->assertOk()
            ->assertSee('value="#ffeeaa"', false)
            ->assertSee('id="theme-dark" value="dark" checked', false)
            ->assertSee('value="large" selected', false);
    }

    public function test_user_can_save_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/preferences', [
                'theme' => 'dark',
                'font_size' => 'large',
                'default_color' => '#aabbcc',
            ])
            ->assertRedirect(route('preferences.edit', [], false))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('dark', $user->theme);
        $this->assertSame('large', $user->font_size);
        $this->assertSame('#aabbcc', $user->default_color);
    }

    public function test_invalid_preferences_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/preferences', [
                'theme' => 'neon',
                'font_size' => 'huge',
                'default_color' => 'red; background:url(x)',
            ])
            ->assertSessionHasErrors(['theme', 'font_size', 'default_color']);

        $user->refresh();
        $this->assertSame('light', $user->theme);
        $this->assertSame('medium', $user->font_size);
        $this->assertSame('#ffffff', $user->default_color);
    }

    public function test_layout_applies_the_saved_theme_font_size_and_color(): void
    {
        $user = User::factory()->create([
            'theme' => 'dark',
            'font_size' => 'large',
            'default_color' => '#112233',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('data-bs-theme="dark"', false)
            ->assertSee('--note-font-size: 1.1rem', false)
            ->assertSee('--note-bg: #112233', false)
            ->assertSee('--note-fg: #ffffff', false);
    }

    public function test_note_text_color_contrasts_with_the_default_color(): void
    {
        $this->assertSame('#212529', User::factory()->make(['default_color' => '#ffffff'])->noteTextColor());
        $this->assertSame('#ffffff', User::factory()->make(['default_color' => '#000000'])->noteTextColor());
        $this->assertSame('#212529', User::factory()->make(['default_color' => 'garbage'])->noteTextColor());
    }

    public function test_invalid_stored_color_falls_back_to_white_in_the_layout_style(): void
    {
        $user = User::factory()->make(['default_color' => 'red; background:url(x)']);

        $this->assertSame('#ffffff', $user->noteBackgroundColor());
        $this->assertStringContainsString('--note-bg: #ffffff;', $user->preferenceStyle());
    }
}
