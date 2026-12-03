<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Note extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $hidden = ['note_password'];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
            'note_password' => 'hashed',
        ];
    }

    private const UNLOCKED_SESSION_KEY = 'unlocked_notes';

    private const UNLOCK_IDLE_SECONDS = 600;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(NoteImage::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(SharedNote::class);
    }

    /**
     * Scope các ghi chú mà user sở hữu hoặc được chia sẻ.
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhereHas('shares', function (Builder $shareQuery) use ($user) {
                    $shareQuery->where('recipient_id', $user->id)
                        ->orWhere('recipient_email', $user->email);
                });
        });
    }

    /**
     * Lấy quyền của user đối với ghi chú ('owner', 'edit', 'read' hoặc null).
     */
    public function permissionFor(User $user): ?string
    {
        if ($this->user_id === $user->id) {
            return 'owner';
        }

        $share = $this->shares()
            ->where(function (Builder $q) use ($user) {
                $q->where('recipient_id', $user->id)
                    ->orWhere('recipient_email', $user->email);
            })
            ->first();

        return $share?->permission;
    }

    public function canEditBy(User $user): bool
    {
        return in_array($this->permissionFor($user), ['owner', 'edit'], true);
    }

    public function isUnlockedForSession(): bool
    {
        if (! $this->is_locked) {
            return true;
        }

        $lastUsedAt = session(self::UNLOCKED_SESSION_KEY, [])[$this->id] ?? null;

        return $lastUsedAt !== null && now()->timestamp - $lastUsedAt <= self::UNLOCK_IDLE_SECONDS;
    }

    public function markUnlockedForSession(): void
    {
        session()->put(self::UNLOCKED_SESSION_KEY.'.'.$this->id, now()->timestamp);
    }

    public function lockForSession(): void
    {
        session()->forget(self::UNLOCKED_SESSION_KEY.'.'.$this->id);
    }
}