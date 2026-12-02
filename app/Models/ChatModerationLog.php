<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatModerationLog extends Model
{
    protected $fillable = [
        'user_id',
        'conversation_id',
        'category',
        'risk_level',
        'action_taken',
        'matched_rules',
        'snippet',
    ];

    protected $casts = [
        'matched_rules' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
