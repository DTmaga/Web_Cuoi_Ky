<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteStatusIndicatorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_note_cards_render_pinned_locked_and_shared_icons(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $note = Note::factory()->for($owner)->create([
            'is_pinned' => true,
            'is_locked' => true,
            'note_password' => 'secret-pass',
        ]);
        $note->shares()->create([
            'owner_id' => $owner->id,
            'recipient_id' => $recipient->id,
            'recipient_email' => $recipient->email,
            'permission' => 'read',
            'shared_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/')
            ->assertOk()
            ->assertSee('aria-label="Pinned note"', false)
            ->assertSee('aria-label="Password protected"', false)
            ->assertSee('aria-label="Shared with 1 user(s)"', false);
    }

    public function test_shared_note_cards_render_shared_pinned_and_locked_icons(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $note = Note::factory()->for($owner)->create([
            'is_pinned' => true,
            'is_locked' => true,
            'note_password' => 'secret-pass',
        ]);
        $note->shares()->create([
            'owner_id' => $owner->id,
            'recipient_id' => $recipient->id,
            'recipient_email' => $recipient->email,
            'permission' => 'read',
            'shared_at' => now(),
        ]);

        $this->actingAs($recipient)
            ->get('/')
            ->assertOk()
            ->assertSee('aria-label="Shared with you"', false)
            ->assertSee('aria-label="Pinned note"', false)
            ->assertSee('aria-label="Password protected"', false);
    }
}
