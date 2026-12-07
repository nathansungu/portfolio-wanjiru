<?php

return [

    // Bookable window: from today + min_days_ahead up to today + horizon_days.
    // The owner can change the horizon on the Booking hours page
    // (App\Services\BookingWindow, setting booking.horizon_days); this is the
    // default until she does, and horizon_options are the choices she gets.
    'min_days_ahead' => 1,
    'horizon_days' => 90,
    'horizon_options' => [30, 60, 90, 180],

    // Hour of day (24h) that is never offered.
    'lunch_hour' => 13,

    'venue' => 'Westlands Office, 4th Floor, Delta Towers, Nairobi',

];
