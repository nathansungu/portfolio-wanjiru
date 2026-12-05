<?php

/*
| Defaults for page titles, descriptions and share previews (see App\DTOs\SeoData).
*/
return [

    'description' => 'Wanjiru Kamau, CPA(K): audit, tax and financial advisory for SMEs, SACCOs and NGOs in Nairobi, Kenya. Book a consultation or request a service online.',

    // 1200x630 share image used when a page has none of its own.
    'image' => '/og-image.png',

    // Business details for Google's structured data (sample values: replace with the real ones).
    'business' => [
        'street' => env('BUSINESS_STREET', 'Delta Towers, Westlands'),
        'locality' => env('BUSINESS_CITY', 'Nairobi'),
        'region' => env('BUSINESS_REGION', 'Nairobi County'),
        'email' => env('BUSINESS_EMAIL'),
        'opens' => '09:00',
        'closes' => '17:00',
    ],

];
