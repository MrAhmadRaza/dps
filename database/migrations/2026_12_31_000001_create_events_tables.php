<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Events shown on the public landing page, managed from the staff portal.
 *
 * Also adds a small key/value table for website text the office can edit
 * (the Events section heading and slogan), and the first event with the
 * default photos that ship in public/frontend_assets/img/events.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->date('event_date')->nullable();
            $table->string('summary', 300)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'event_date']);
        });

        Schema::create('event_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('path');                 // relative to public/, e.g. upload/events/3/abc.jpg
            $table->string('thumb_path');
            $table->string('caption', 150)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);   // 0 = cover
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $this->seedDefaultEvent();
    }

    public function down(): void
    {
        Schema::dropIfExists('event_photos');
        Schema::dropIfExists('events');
        Schema::dropIfExists('site_settings');
    }

    private function seedDefaultEvent(): void
    {
        $now = now();
        $eventId = DB::table('events')->insertGetId([
            'title'        => 'Annual Sports Gala 2026',
            'event_date'   => '2026-12-23',
            'summary'      => 'Students, families and guests came together to celebrate a year of sport and teamwork, with trophies for our top performers.',
            'is_published' => true,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $captions = [
            'Trophy winners with their teachers',
            'Prize distribution',
            'Prize distribution',
            'Guests at the Sports Gala',
            'A student addresses the gathering',
        ];

        foreach ($captions as $i => $caption) {
            $n = $i + 1;
            DB::table('event_photos')->insert([
                'event_id'   => $eventId,
                'path'       => "frontend_assets/img/events/sports-gala-2026-{$n}.jpg",
                'thumb_path' => "frontend_assets/img/events/sports-gala-2026-{$n}-thumb.jpg",
                'caption'    => $caption,
                'width'      => 1280,
                'height'     => 853,
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
