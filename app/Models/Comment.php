<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        // HW4: user_id хранит автора; значение берём из текущей сессии, не из формы.
        'user_id',
        'content',
        'is_approved',
    ];

    // HW4: статус модерации читается как true/false.
    protected function casts(): array
    {
        return ['is_approved' => 'boolean'];
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // HW4: явная связь комментария с его автором через существующий user_id.
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
