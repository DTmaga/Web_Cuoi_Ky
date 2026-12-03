<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NoteSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_are_unlocked_by_default(): void
    {
        $note = Note::factory()->create();

        $this->assertFalse($note->fresh()->is_locked);
        $this->assertNull($note->fresh()->note_password);
    }

    public function test_note_password_is_stored_as_a_hash(): void
    {
        $note = Note::factory()->create(['is_locked' => true, 'note_password' => 'secret-pass']);

        $stored = $note->fresh()->note_password;

        $this->assertNotSame('secret-pass', $stored);
        $this->assertTrue(Hash::check('secret-pass', $stored));
    }

    public function test_note_password_hash_is_not_serialized(): void
    {
        $note = Note::factory()->create(['is_locked' => true, 'note_password' => 'secret-pass']);

        $this->assertArrayNotHasKey('note_password', $note->fresh()->toArray());
    }
}
