<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
            'is_locked' => 'boolean',
            'note_password' => 'hashed',
        ];
    }

    // Liên kết ngược: 1 Ghi chú thuộc về 1 User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
