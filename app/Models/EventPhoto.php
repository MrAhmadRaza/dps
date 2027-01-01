<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventPhoto extends Model
{
    protected $fillable = ['event_id', 'path', 'thumb_path', 'caption', 'width', 'height', 'sort_order'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(SchoolEvent::class, 'event_id');
    }

    public function url(): string
    {
        return asset($this->path);
    }

    public function thumbUrl(): string
    {
        return asset($this->thumb_path);
    }

    /**
     * Delete the image files, but only ones the portal uploaded. The default
     * photos in frontend_assets are part of the site and are never removed.
     */
    public function deleteFiles(): void
    {
        $dir = trim(config('school.events.upload_dir', 'upload/events'), '/') . '/';

        foreach ([$this->path, $this->thumb_path] as $path) {
            if ($path && str_starts_with($path, $dir) && !str_contains($path, '..')) {
                @unlink(public_path($path));
            }
        }
    }
}
