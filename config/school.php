<?php

/*
|--------------------------------------------------------------------------
| School profile (public website)
|--------------------------------------------------------------------------
| Every fact shown on the public landing page lives here, so it can be
| corrected in one place. Items marked "VERIFY" are placeholders carried
| over from the previous site and should be confirmed by the school.
*/

return [
    'name'       => 'Dunyapur Public School',
    'short_name' => 'DPS Dunyapur',
    'motto'      => ['Knowledge', 'Discipline', 'Success'],
    'founded'    => 1992,                                   // VERIFY (old site said both 1985 and 1992)

    'address'    => 'Multan Road, Dunyapur, District Lodhran, Punjab, Pakistan', // VERIFY
    'phone'      => '0608-304869',                      // VERIFY (placeholder)
    'whatsapp'   => '',                                     // digits only with country code, e.g. 923001234567; empty hides every WhatsApp button
    'email'      => 'dpsdunyapur@gmail.com',              // VERIFY (placeholder)
    'hours'      => 'Mon – Sat, 8:00 AM – 2:00 PM',         // VERIFY
    'map_query'  => 'Dunyapur Public School, Dunyapur',

    'principal'  => [
        'name'  => 'Chaudhary Muhammad Amjad',
        'title' => 'Principal, Dunyapur Public School',
    ],

    // Shown above the Principal's message, in this order. When an officer is
    // transferred, change the entry and replace the photo (640x800 JPG in
    // public/frontend_assets/img; 'photo' is the file name without .jpg).
    // 'line' and 'message' are in the school's voice ("we"), not quotes from the
    // officer. Leave the list empty to hide the section.
    'leadership' => [
        [
            'role'  => 'Chairman',
            'name'  => 'Chaudhary Muhammad Ashraf',
            'post'  => 'Deputy Commissioner, Lodhran',
            'photo' => 'chairman',
            'line'    => 'A good school lifts the whole community.',
            'message' => [
                'At DPS, we see education as a shared responsibility. When the school, parents and the community work together, every child gets a fair chance to learn, grow and move ahead.',
                'Our aim is simple: a school where knowledge is valued, discipline is a habit and success is within reach of every student.',
            ],
        ],
        [
            'role'  => 'Secretary',
            'name'  => 'Muhammad Junaid Khan',
            'post'  => 'Assistant Commissioner, Dunyapur',
            'photo' => 'secretary',
            'line'    => 'Great schools are built one good day at a time.',
            'message' => [
                'Punctual classes, prepared teachers and a safe, clean campus may seem like small things, but together they shape how a child learns. We take care to get them right every day.',
                'We also want every parent to feel heard. Your trust and your suggestions help us make DPS better for the children of Dunyapur.',
            ],
        ],
    ],

    // Headline numbers shown under the hero ("years of legacy" is computed
    // from 'founded'). VERIFY the student count (carried over from old site).
    'stats' => [
        ['value' => 2300, 'suffix' => '+', 'label' => 'Students enrolled'],
        ['value' => 4,    'suffix' => '',  'label' => 'Dedicated science labs'],
    ],

    'admissions_session' => '2026–27',

    // Events section on the landing page. Events are managed in the staff
    // portal (Website > Events); the heading and slogan here are only used
    // until the office saves its own there.
    'events' => [
        'heading'       => 'Moments that make us proud',
        'slogan'        => 'Sports days, celebrations and achievements from life at DPS.',
        'on_home'       => 4,                // newest published events shown on the landing page
        'max_photos'    => 30,               // per event
        'upload_dir'    => 'upload/events',  // inside public/
        'max_upload_kb' => 10240,            // per photo, before compression
        'max_edge'      => 1600,             // full-size photo, longest side in px
        'quality'       => 75,               // JPEG quality, full size
        'thumb_edge'    => 720,              // thumbnail used on the landing page
        'thumb_quality' => 70,
    ],

    // DPS has no social accounts yet. Paste a full page link to show its icon
    // in the footer; an empty value keeps the icon hidden.
    'social' => [
        'facebook'  => '',
        'instagram' => '',
        'youtube'   => '',
    ],
];
