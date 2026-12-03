<?php

namespace App\Models;

use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'avatar_path', 'theme', 'font_size', 'default_color'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Allowed values for the global theme preference.
     *
     * @var list<string>
     */
    public const THEMES = ['light', 'dark'];

    /**
     * Allowed note font sizes mapped to their CSS font-size values.
     *
     * @var array<string, string>
     */
    public const FONT_SIZES = [
        'small' => '0.8rem',
        'medium' => '0.9rem',
        'large' => '1.1rem',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relative URL of the uploaded avatar, or null when none is set.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null
        );
    }

    /**
     * Inline CSS variables that apply the user's note preferences.
     */
    public function preferenceStyle(): string
    {
        $fontSize = self::FONT_SIZES[$this->font_size] ?? self::FONT_SIZES['medium'];

        return sprintf(
            '--note-font-size: %s; --note-bg: %s; --note-fg: %s;',
            $fontSize,
            $this->noteBackgroundColor(),
            $this->noteTextColor()
        );
    }

    /**
     * The default note color, or white when the stored value is not a 6-digit hex color.
     */
    public function noteBackgroundColor(): string
    {
        $color = (string) $this->default_color;

        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#ffffff';
    }

    /**
     * Pick a readable text color for the default note color.
     */
    public function noteTextColor(): string
    {
        $hex = ltrim($this->noteBackgroundColor(), '#');

        [$red, $green, $blue] = array_map('hexdec', str_split($hex, 2));
        $luminance = (0.299 * $red + 0.587 * $green + 0.114 * $blue) / 255;

        return $luminance > 0.55 ? '#212529' : '#ffffff';
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new QueuedVerifyEmail)->afterCommit());
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }
}