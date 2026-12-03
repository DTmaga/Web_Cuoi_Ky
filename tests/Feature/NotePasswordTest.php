<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function lockedNote(User $user, string $password = 'secret-pass'): Note
    {
        return Note::factory()->create([
            'user_id' => $user->id,
            'title' => 'Private title',
            'content' => 'Private content',
            'is_locked' => true,
            'note_password' => $password,
        ]);
    }

    public function test_guests_cannot_use_note_password_routes(): void
    {
        $note = Note::factory()->create();

        $this->post("/notes/{$note->id}/password")->assertRedirect(route('login', [], false));
        $this->post("/notes/{$note->id}/unlock")->assertRedirect(route('login', [], false));
        $this->put("/notes/{$note->id}/password")->assertRedirect(route('login', [], false));
        $this->delete("/notes/{$note->id}/password")->assertRedirect(route('login', [], false));
    }

    public function test_user_can_enable_a_password_with_confirmation(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/password", ['password' => 'secret-pass', 'password_confirmation' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('note.is_locked', true)
            ->assertJsonMissingPath('note.note_password');

        $note->refresh();
        $this->assertTrue($note->is_locked);
        $this->assertNotSame('secret-pass', $note->note_password);
        $this->assertTrue(Hash::check('secret-pass', $note->note_password));
    }

    public function test_enabling_requires_a_matching_confirmation_and_minimum_length(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/password", ['password' => 'secret-pass', 'password_confirmation' => 'different'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/password", ['password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertFalse($note->fresh()->is_locked);
    }

    public function test_enabling_on_an_already_protected_note_is_rejected(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/password", ['password' => 'other-pass', 'password_confirmation' => 'other-pass'])
            ->assertUnprocessable();

        $this->assertTrue(Hash::check('secret-pass', $note->fresh()->note_password));
    }

    public function test_users_cannot_manage_other_users_note_passwords(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $note = $this->lockedNote($owner);

        $this->actingAs($intruder)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertNotFound();
        $this->actingAs($intruder)->putJson("/notes/{$note->id}/password", [
            'current_password' => 'secret-pass', 'password' => 'new-pass', 'password_confirmation' => 'new-pass',
        ])->assertNotFound();
        $this->actingAs($intruder)->deleteJson("/notes/{$note->id}/password", ['current_password' => 'secret-pass'])->assertNotFound();
        $this->actingAs($intruder)->putJson("/notes/{$note->id}", ['title' => 'x'])->assertNotFound();
    }

    public function test_unlock_requires_the_correct_password_and_returns_the_content(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/unlock", ['password' => 'wrong-pass'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($user)
            ->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('note.content', 'Private content')
            ->assertJsonMissingPath('note.note_password');
    }

    public function test_locked_notes_cannot_be_edited_or_deleted_until_unlocked(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)->putJson("/notes/{$note->id}", ['title' => 'Hacked'])->assertStatus(423);
        $this->actingAs($user)->deleteJson("/notes/{$note->id}")->assertStatus(423);
        $this->assertSame('Private title', $note->fresh()->title);

        $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertOk();

        $this->putJson("/notes/{$note->id}", ['title' => 'Edited'])->assertOk();
        $this->assertSame('Edited', $note->fresh()->title);

        $this->deleteJson("/notes/{$note->id}")->assertOk();
        $this->assertModelMissing($note);
    }

    public function test_unlocking_one_note_does_not_unlock_another(): void
    {
        $user = User::factory()->create();
        $first = $this->lockedNote($user);
        $second = $this->lockedNote($user, 'another-pass');

        $this->actingAs($user)->postJson("/notes/{$first->id}/unlock", ['password' => 'secret-pass'])->assertOk();

        $this->putJson("/notes/{$second->id}", ['title' => 'Nope'])->assertStatus(423);
    }

    public function test_unprotected_notes_are_unaffected(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/notes/{$note->id}", ['title' => 'Fine'])->assertOk();
        $this->deleteJson("/notes/{$note->id}")->assertOk();
    }

    public function test_dashboard_hides_locked_content_but_keeps_an_unlock_from_another_tab(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertOk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Private title')
            ->assertDontSee('Private content');

        $this->putJson("/notes/{$note->id}", ['title' => 'Still editable'])->assertOk();
    }

    public function test_note_can_be_locked_again_explicitly(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertOk();
        $this->postJson("/notes/{$note->id}/lock")->assertOk();

        $this->putJson("/notes/{$note->id}", ['title' => 'Nope'])->assertStatus(423);
    }

    public function test_other_users_cannot_lock_a_note_again(): void
    {
        $note = $this->lockedNote(User::factory()->create());

        $this->actingAs(User::factory()->create())->postJson("/notes/{$note->id}/lock")->assertNotFound();
    }

    public function test_unlock_expires_after_ten_idle_minutes_and_activity_extends_it(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertOk();

        $this->travel(9)->minutes();
        $this->putJson("/notes/{$note->id}", ['title' => 'Active'])->assertOk();

        $this->travel(9)->minutes();
        $this->putJson("/notes/{$note->id}", ['title' => 'Still active'])->assertOk();

        $this->travel(11)->minutes();
        $this->putJson("/notes/{$note->id}", ['title' => 'Too late'])->assertStatus(423);
    }

    public function test_enabling_a_password_leaves_the_note_locked_even_after_an_earlier_unlock(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson("/notes/{$note->id}/password", ['password' => 'secret-pass', 'password_confirmation' => 'secret-pass'])->assertOk();

        $this->putJson("/notes/{$note->id}", ['title' => 'Nope'])->assertStatus(423);
    }

    public function test_changing_the_password_requires_the_current_password_and_a_confirmation(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)
            ->putJson("/notes/{$note->id}/password", [
                'current_password' => 'wrong-pass', 'password' => 'new-secret', 'password_confirmation' => 'new-secret',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->putJson("/notes/{$note->id}/password", [
                'current_password' => 'secret-pass', 'password' => 'new-secret', 'password_confirmation' => 'mismatch',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('secret-pass', $note->fresh()->note_password));

        $this->actingAs($user)
            ->putJson("/notes/{$note->id}/password", [
                'current_password' => 'secret-pass', 'password' => 'new-secret', 'password_confirmation' => 'new-secret',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-secret', $note->fresh()->note_password));
    }

    public function test_changing_the_password_on_an_unprotected_note_is_rejected(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->putJson("/notes/{$note->id}/password", [
                'current_password' => 'x', 'password' => 'new-secret', 'password_confirmation' => 'new-secret',
            ])
            ->assertUnprocessable();
    }

    public function test_disabling_requires_the_current_password_and_clears_the_hash(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);

        $this->actingAs($user)
            ->deleteJson("/notes/{$note->id}/password", ['current_password' => 'wrong-pass'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue($note->fresh()->is_locked);

        $this->actingAs($user)
            ->deleteJson("/notes/{$note->id}/password", ['current_password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('note.is_locked', false);

        $note->refresh();
        $this->assertFalse($note->is_locked);
        $this->assertNull($note->note_password);
    }

    public function test_wrong_password_attempts_are_rate_limited_per_note(): void
    {
        $user = User::factory()->create();
        $note = $this->lockedNote($user);
        $other = $this->lockedNote($user, 'another-pass');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'wrong-pass'])->assertUnprocessable();
        }

        $this->actingAs($user)->postJson("/notes/{$note->id}/unlock", ['password' => 'secret-pass'])->assertStatus(429);
        $this->actingAs($user)->postJson("/notes/{$other->id}/unlock", ['password' => 'another-pass'])->assertOk();
    }
}
