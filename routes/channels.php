<?php

use App\Models\Note;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notes.{noteId}', function ($user, int $noteId) {
    $note = Note::find($noteId);

    if (! $note) {
        return false;
    }

    return $note->permissionFor($user) !== null;
});