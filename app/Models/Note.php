<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    // Cho phép thêm dữ liệu vào tất cả các cột
    protected $guarded = [];

    // Liên kết ngược: 1 Ghi chú thuộc về 1 User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}