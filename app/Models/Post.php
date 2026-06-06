<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'topic',
        'content',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
        ];
    }

    public function isPending(): bool
    {
        return $this->status === PostStatus::Pending;
    }

    public function isGenerated(): bool
    {
        return $this->status === PostStatus::Generated;
    }
}
