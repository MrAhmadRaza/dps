<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An event shown on the landing page (named SchoolEvent so it never clashes
 * with Laravel's global "Event" facade alias).
 */
class SchoolEvent extends Model
{
    protected $table = 'events';

    protected $fillable = ['title', 'event_date', 'summary', 'is_published'];

    protected $casts = [
        'event_date'   => 'date',
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Remove uploaded files with the event (rows go by cascade).
        static::deleting(function (SchoolEvent $event) {
            $event->photos()->get()->each->deleteFiles();
        });
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Newest first; events without a date go last. */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByRaw('event_date IS NULL')->orderByDesc('event_date')->orderByDesc('id');
    }

    public function cover(): ?EventPhoto
    {
        return $this->photos->first();
    }
}
