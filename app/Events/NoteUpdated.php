<?php

namespace App\Events;

use App\Models\Note;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NoteUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Note $note,
        public User $editor
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('notes.'.$this->note->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'note.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->note->id,
            'title' => $this->note->is_locked ? null : $this->note->title,
            'content' => $this->note->is_locked ? null : $this->note->content,
            'is_locked' => $this->note->is_locked,
            'editor' => [
                'id' => $this->editor->id,
                'name' => $this->editor->name,
            ],
            'updated_at' => $this->note->updated_at?->toIso8601String(),
        ];
    }
}