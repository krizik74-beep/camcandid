<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'hosts',
        'date',
        'venue',
        'description',
        'hashtag',
        'max_photos_per_guest',
        'allow_gallery_upload',
        'default_frame_style',
        'frame_caption',
        'passcode',
        'cover_image',
    ];

    protected function casts(): array
    {
        return [
            'max_photos_per_guest' => 'integer',
            'allow_gallery_upload' => 'boolean',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'event_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'event_id');
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'hosts' => $this->hosts,
            'date' => $this->date,
            'venue' => $this->venue ?? '',
            'description' => $this->description ?? '',
            'hashtag' => $this->hashtag ?? '',
            'maxPhotosPerGuest' => $this->max_photos_per_guest,
            'allowGalleryUpload' => (bool) $this->allow_gallery_upload,
            'defaultFrameStyle' => $this->default_frame_style,
            'frameCaption' => $this->frame_caption ?? '',
            'passcode' => $this->passcode,
            'coverImage' => $this->cover_image,
            'participantCount' => $this->users()->where('role', 'guest')->count(),
        ];
    }
}
