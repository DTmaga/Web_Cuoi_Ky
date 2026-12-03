<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Note extends Model
{
    use HasFactory;

    // Cho phép thêm dữ liệu vào tất cả các cột
    protected $guarded = [];

    /**
     * The note password hash must never be serialized to clients.
     *
     * @var list<string>
     */
    protected $hidden = ['note_password'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
            'note_password' => 'hashed',
        ];
    }

    /**
     * Session key mapping ids of password-protected notes to the time they were last used while unlocked.
     */
    private const UNLOCKED_SESSION_KEY = 'unlocked_notes';

    /**
     * Seconds a note stays unlocked without activity.
     */
    private const UNLOCK_IDLE_SECONDS = 600;

    // Liên kết ngược: 1 Ghi chú thuộc về 1 User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // 1 Ghi chú có nhiều Nhãn (quan hệ N-N qua bảng label_note)
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    // 1 Ghi chú có nhiều Ảnh đính kèm
    public function images(): HasMany
    {
        return $this->hasMany(NoteImage::class);
    }

    public function isUnlockedForSession(): bool
    {
        if (! $this->is_locked) {
            return true;
        }

        $lastUsedAt = session(self::UNLOCKED_SESSION_KEY, [])[$this->id] ?? null;

        return $lastUsedAt !== null && now()->timestamp - $lastUsedAt <= self::UNLOCK_IDLE_SECONDS;
    }

    /**
     * Unlock the note for this session, or extend an existing unlock.
     */
    public function markUnlockedForSession(): void
    {
        session()->put(self::UNLOCKED_SESSION_KEY.'.'.$this->id, now()->timestamp);
    }

    public function lockForSession(): void
    {
        session()->forget(self::UNLOCKED_SESSION_KEY.'.'.$this->id);
    }
}