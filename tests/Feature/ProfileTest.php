<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_profile_routes(): void
    {
        $this->get('/profile')->assertRedirect(route('login', [], false));
        $this->put('/profile')->assertRedirect(route('login', [], false));
        $this->put('/profile/password')->assertRedirect(route('login', [], false));
    }

    public function test_profile_page_shows_name_email_and_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Tan Nguyen', 'avatar_path' => 'avatars/me.png']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Tan Nguyen')
            ->assertSee($user->email)
            ->assertSee('/storage/avatars/me.png', false);
    }

    public function test_user_can_update_display_name_without_changing_email(): void
    {
        $user = User::factory()->create(['email' => 'tan@example.com']);

        $this->actingAs($user)
            ->put('/profile', ['name' => 'New Name', 'email' => 'other@example.com'])
            ->assertRedirect(route('profile.show', [], false))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('tan@example.com', $user->email);
    }

    public function test_display_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_user_can_upload_an_avatar_and_replacing_it_removes_the_old_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('first.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $firstPath = $user->refresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('second.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $secondPath = $user->refresh()->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_updating_name_keeps_the_existing_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar_path' => 'avatars/keep.png']);
        Storage::disk('public')->put('avatars/keep.png', 'x');

        $this->actingAs($user)->put('/profile', ['name' => 'Renamed']);

        $this->assertSame('avatars/keep.png', $user->refresh()->avatar_path);
        Storage::disk('public')->assertExists('avatars/keep.png');
    }

    public function test_avatar_must_be_a_small_raster_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('avatar');

        $this->actingAs($user)
            ->put('/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml')])
            ->assertSessionHasErrors('avatar');

        $this->actingAs($user)
            ->put('/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->image('big.png')->size(3000)])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_user_can_change_password_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertRedirect(route('profile.show', [], false))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-1', $user->password));
        $this->assertNotSame('new-password-1', $user->password);
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->refresh()->password));
    }

    public function test_password_change_requires_confirmation_length_and_a_different_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'mismatch-1',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'old-password',
                'password_confirmation' => 'old-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->refresh()->password));
    }

    public function test_password_change_signs_out_other_sessions_but_keeps_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $oldHash = $user->password;

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/')->assertOk();

        $this->flushSession();
        $this->actingAs($user->refresh())
            ->withSession(['password_hash_web' => $oldHash])
            ->get('/')
            ->assertRedirect(route('login', [], false));
    }

    public function test_password_change_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->actingAs($user)->put('/profile/password', ['current_password' => 'wrong']);
        }

        $this->actingAs($user)
            ->put('/profile/password', ['current_password' => 'wrong'])
            ->assertStatus(429);
    }
}
