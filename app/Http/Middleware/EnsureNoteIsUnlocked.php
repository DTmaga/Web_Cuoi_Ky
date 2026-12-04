<?php

namespace App\Http\Middleware;

use App\Models\Note;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNoteIsUnlocked
{
    /**
     * Block access to a password-protected note until its password was verified in this session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $noteId = $request->route('note');

        if ($noteId === null) {
            return $next($request);
        }

        $note = Note::accessibleBy($request->user())->findOrFail($noteId);

        if (! $note->isUnlockedForSession()) {
            return response()->json([
                'status' => 'locked',
                'message' => __('This note is password protected.'),
            ], 423);
        }

        if ($note->is_locked) {
            $note->markUnlockedForSession();
        }

        return $next($request);
    }
}