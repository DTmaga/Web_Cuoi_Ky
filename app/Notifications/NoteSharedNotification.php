<?php

namespace App\Notifications;

use App\Models\Note;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NoteSharedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Note $note,
        public User $owner,
        public string $permission
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $permissionLabel = $this->permission === 'edit' ? 'Can Edit' : 'Read-only';
        $noteTitle = $this->note->title ?: 'Untitled Note';

        return (new MailMessage)
            ->subject("{$this->owner->name} shared a note with you")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->owner->name} ({$this->owner->email}) shared the note \"{$noteTitle}\" with you.")
            ->line("Access permission: {$permissionLabel}")
            ->action('Open Notes Dashboard', url('/?tab=shared'))
            ->line('Thank you for using our Note Management application!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'note_id' => $this->note->id,
            'note_title' => $this->note->title ?: 'Untitled',
            'owner_name' => $this->owner->name,
            'owner_email' => $this->owner->email,
            'permission' => $this->permission,
            'message' => "{$this->owner->name} shared \"{$this->note->title}\" with you ({$this->permission}).",
        ];
    }
}