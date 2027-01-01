<?php

namespace App\Services\Events;

use App\Models\EventPhoto;
use App\Models\SchoolEvent;
use App\Services\Images\WebImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Turns uploaded photos into a compressed full-size image and a thumbnail. */
class EventPhotoStore
{
    /**
     * @param  UploadedFile[]  $files
     * @return string[]  one message per photo that could not be saved
     */
    public function add(SchoolEvent $event, array $files): array
    {
        $cfg   = config('school.events');
        $dir   = trim($cfg['upload_dir'] ?? 'upload/events', '/') . '/' . $event->id;
        $order = (int) $event->photos()->max('sort_order');
        $order = $event->photos()->exists() ? $order + 1 : 0;
        $errors = [];

        foreach ($files as $file) {
            $name  = Str::lower(Str::random(20));
            $full  = "{$dir}/{$name}.jpg";
            $thumb = "{$dir}/{$name}-thumb.jpg";

            try {
                $size = WebImage::save($file->getRealPath(), public_path($full), $cfg['max_edge'] ?? 1600, $cfg['quality'] ?? 75);
                WebImage::save($file->getRealPath(), public_path($thumb), $cfg['thumb_edge'] ?? 720, $cfg['thumb_quality'] ?? 70);
            } catch (Throwable $e) {
                @unlink(public_path($full));
                @unlink(public_path($thumb));
                Log::warning('Event photo upload failed', ['event' => $event->id, 'file' => $file->getClientOriginalName(), 'error' => $e->getMessage()]);
                $errors[] = $file->getClientOriginalName() . ': ' . $e->getMessage();
                continue;
            }

            EventPhoto::create([
                'event_id'   => $event->id,
                'path'       => $full,
                'thumb_path' => $thumb,
                'width'      => $size['width'],
                'height'     => $size['height'],
                'sort_order' => $order++,
            ]);
        }

        return $errors;
    }
}
