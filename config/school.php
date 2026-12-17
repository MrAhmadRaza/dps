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
    // Leave the list empty to hide the section.
    'leadership' => [
        [
            'role'  => 'Chairman',
            'name'  => 'Chaudhary Muhammad Ashrif',     // VERIFY spelling (Ashrif / Ashraf)
            'post'  => 'Deputy Commissioner, Lodhran',
            'photo' => 'chairman',
        ],
        [
            'role'  => 'Secretary',
            'name'  => 'Muhammad Junaid Khan',
            'post'  => 'Assistant Commissioner, Dunyapur',
            'photo' => 'secretary',
        ],
    ],

    // Headline numbers shown under the hero ("years of legacy" is computed
    // from 'founded'). VERIFY the student count (carried over from old site).
    'stats' => [
        ['value' => 2300, 'suffix' => '+', 'label' => 'Students enrolled'],
        ['value' => 4,    'suffix' => '',  'label' => 'Dedicated science labs'],
    ],

    'admissions_session' => '2026–27',

    // DPS has no social accounts yet. Paste a full page link to show its icon
    // in the footer; an empty value keeps the icon hidden.
    'social' => [
        'facebook'  => '',
        'instagram' => '',
        'youtube'   => '',
    ],
];
