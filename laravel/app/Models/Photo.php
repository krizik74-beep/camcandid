<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Photo extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'event_id',
        'user_id',
        'guest_name',
        'photo_path',
        'photo_url',
        'file_size',
        'mime',
        'consent_at',
        'ip_address',
        'caption',
        'filter',
        'frame_style',
        'likes',
    ];

    protected function casts(): array
    {
        return [
            'likes' => 'integer',
            'file_size' => 'integer',
            'consent_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function photoLikes(): HasMany
    {
        return $this->hasMany(PhotoLike::class, 'photo_id');
    }

    public function toFrontendArray(?int $viewerUserId = null): array
    {
        $likedByMe = false;
        if ($viewerUserId) {
            $likedByMe = $this->photoLikes->contains('user_id', $viewerUserId);
        }

        return [
            'id' => $this->id,
            'eventId' => $this->event_id,
            'userId' => $this->user_id,
            'guestName' => $this->guest_name,
            'photoUrl' => $this->photo_url,
            'caption' => $this->caption ?? '',
            'filter' => $this->filter,
            'frameStyle' => $this->frame_style,
            'likes' => $this->likes,
            'likedByMe' => $likedByMe,
            'createdAt' => $this->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ];
    }
}
