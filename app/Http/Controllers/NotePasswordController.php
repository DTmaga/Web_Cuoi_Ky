<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class NotePasswordController extends Controller
{
    private const PASSWORD_RULES = ['required', 'string', 'min:6', 'max:255', 'confirmed'];

    public function store(Request $request, string $note): JsonResponse
    {
        $note = $this->findOwnedNote($request, $note);

        if ($note->is_locked) {
            throw ValidationException::withMessages([
                'password' => __('This note already has a password.'),
            ]);
        }

        $validated = $request->validate(['password' => self::PASSWORD_RULES]);

        $note->update(['note_password' => $validated['password'], 'is_locked' => true]);
        $note->lockForSession();

        return $this->noteState($note);
    }

    public function unlock(Request $request, string $note): JsonResponse
    {
        $note = Note::accessibleBy($request->user())->findOrFail($note);

        $request->validate(['password' => ['required', 'string']]);

        if (! $note->is_locked) {
            return response()->json([
                'status' => 'success',
                'note' => $note->only(['id', 'title', 'content', 'is_locked']),
            ]);
        }

        $this->assertPasswordMatches($note, $request->input('password'), 'password');
        $note->markUnlockedForSession();

        return response()->json([
            'status' => 'success',
            'note' => $note->only(['id', 'title', 'content', 'is_locked']),
        ]);
    }

    public function lock(Request $request, string $note): JsonResponse
    {
        Note::accessibleBy($request->user())->findOrFail($note)->lockForSession();

        return response()->json(['status' => 'success']);
    }

    public function update(Request $request, string $note): JsonResponse
    {
        $note = $this->findLockedNote($request, $note);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => self::PASSWORD_RULES,
        ]);

        $this->assertPasswordMatches($note, $validated['current_password'], 'current_password');

        $note->update(['note_password' => $validated['password']]);

        return $this->noteState($note);
    }

    public function destroy(Request $request, string $note): JsonResponse
    {
        $note = $this->findLockedNote($request, $note);

        $validated = $request->validate(['current_password' => ['required', 'string']]);

        $this->assertPasswordMatches($note, $validated['current_password'], 'current_password');

        $note->update(['note_password' => null, 'is_locked' => false]);

        return $this->noteState($note);
    }

    private function findOwnedNote(Request $request, string $id): Note
    {
        return $request->user()->notes()->findOrFail($id);
    }

    private function findLockedNote(Request $request, string $id): Note
    {
        $note = $this->findOwnedNote($request, $id);

        if (! $note->is_locked) {
            throw ValidationException::withMessages([
                'current_password' => __('This note does not have a password.'),
            ]);
        }

        return $note;
    }

    private function assertPasswordMatches(Note $note, string $password, string $field): void
    {
        if (! Hash::check($password, (string) $note->note_password)) {
            throw ValidationException::withMessages([
                $field => __('The note password is incorrect.'),
            ]);
        }
    }

    private function noteState(Note $note): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'note' => $note->only(['id', 'is_locked']),
        ]);
    }
}