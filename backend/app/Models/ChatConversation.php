<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    protected $fillable = [
        'session_id',
        'channel',
        'external_user_id',
        'external_username',
        'last_user_message_at',
        'member_id',
        'locale',
        'page_url',
        'ip',
        'user_agent',
        'needs_human',
        'bot_paused',
        'is_read',
        'message_count',
        'last_message_at',
    ];

    protected $casts = [
        'needs_human' => 'boolean',
        'bot_paused' => 'boolean',
        'is_read' => 'boolean',
        'message_count' => 'integer',
        'last_message_at' => 'datetime',
        'last_user_message_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }
}
