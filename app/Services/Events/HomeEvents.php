<?php

namespace App\Services\Events;

use App\Models\SchoolEvent;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/** What the landing page's Events section shows. */
class HomeEvents
{
    public const HEADING_KEY = 'events.heading';
    public const SLOGAN_KEY  = 'events.slogan';

    /** @return array{heading:string, slogan:?string, events:Collection} */
    public static function load(): array
    {
        $cfg = config('school.events');
        $block = ['heading' => $cfg['heading'], 'slogan' => $cfg['slogan'], 'events' => collect()];

        // The landing page must never fail because of this section
        // (e.g. before "php artisan migrate" has been run on a server).
        try {
            $block['heading'] = SiteSetting::get(self::HEADING_KEY, $cfg['heading']);
            $block['slogan']  = SiteSetting::get(self::SLOGAN_KEY, $cfg['slogan']);
            $block['events']  = SchoolEvent::published()
                ->whereHas('photos')
                ->with('photos')
                ->newestFirst()
                ->limit($cfg['on_home'] ?? 4)
                ->get();
        } catch (Throwable $e) {
            Log::warning('Events section skipped: ' . $e->getMessage());
        }

        return $block;
    }
}
