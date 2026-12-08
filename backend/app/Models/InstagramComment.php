<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstagramComment extends Model
{
    protected $fillable = [
        'comment_id', 'media_id', 'from_id', 'username', 'text', 'instagram_rule_id', 'status', 'error',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(InstagramRule::class, 'instagram_rule_id');
    }
}
