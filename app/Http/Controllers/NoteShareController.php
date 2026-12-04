<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\SharedNote;
use App\Models\User;
use App\Notifications\NoteSharedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NoteShareController extends Controller
{
    public function index(Request $request, string $noteId): JsonResponse
    {
        $note = $request->user()->notes()->findOrFail($noteId);

        $shares = $note->shares()
            ->with('recipient:id,name,email')
            ->orderByDesc('shared_at')
            ->get()
            ->map(fn (SharedNote $share) => [
                'id' => $share->id,
                'recipient_email' => $share->recipient_email,
                'recipient_name' => $share->recipient?->name ?? $share->recipient_email,
                'permission' => $share->permission,
                'shared_at' => $share->shared_at?->format('M d, Y H:i'),
            ]);

        return response()->json([
            'status' => 'success',
            'shares' => $shares,
        ]);
    }

    public function store(Request $request, string $noteId): JsonResponse
    {
        $owner = $request->user();
        $note = $owner->notes()->findOrFail($noteId);

        $validated = $request->validate([
            'email' => ['required', 'email', Rule::exists('users', 'email')],
            'permission' => ['required', Rule::in(['read', 'edit'])],
        ], [
            'email.exists' => __('No registered user found with this email address.'),
        ]);

        $recipient = User::where('email', $validated['email'])->firstOrFail();

        if ($recipient->id === $owner->id) {
            throw ValidationException::withMessages([
                'email' => __('You cannot share a note with yourself.'),
            ]);
        }

        $share = SharedNote::updateOrCreate(
            [
                'note_id' => $note->id,
                'recipient_email' => $recipient->email,
            ],
            [
                'owner_id' => $owner->id,
                'recipient_id' => $recipient->id,
                'permission' => $validated['permission'],
                'shared_at' => now(),
            ]
        );

        $recipient->notify((new NoteSharedNotification($note, $owner, $validated['permission']))->afterCommit());

        return response()->json([
            'status' => 'success',
            'share' => [
                'id' => $share->id,
                'recipient_email' => $recipient->email,
                'recipient_name' => $recipient->name,
                'permission' => $share->permission,
                'shared_at' => $share->shared_at?->format('M d, Y H:i'),
            ],
        ], 201);
    }

    public function update(Request $request, string $noteId, SharedNote $share): JsonResponse
    {
        $note = $request->user()->notes()->findOrFail($noteId);
        abort_if($share->note_id !== $note->id, 404);

        $validated = $request->validate([
            'permission' => ['required', Rule::in(['read', 'edit'])],
        ]);

        $share->update([
            'permission' => $validated['permission'],
        ]);

        return response()->json([
            'status' => 'success',
            'share' => [
                'id' => $share->id,
                'permission' => $share->permission,
            ],
        ]);
    }

    public function destroy(Request $request, string $noteId, SharedNote $share): JsonResponse
    {
        $note = $request->user()->notes()->findOrFail($noteId);
        abort_if($share->note_id !== $note->id, 404);

        $share->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['status' => 'success']);
    }
}