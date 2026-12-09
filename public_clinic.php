<?php

return [
    'name' => 'Sajivora Clinic',
    'hours' => '9:00 AM–5:00 PM',
    'opening_days' => 'Monday–Friday',
    'timezone' => 'Asia/Kathmandu',
    'booking_opens' => '09:00',
    'booking_closes' => '17:00',
    'booking_weekdays' => [1, 2, 3, 4, 5], // ISO weekday numbers, Monday is 1.
    'booking_slot_minutes' => 30,
    'address' => [],
    'directions_url' => '',
    'reception_phone' => '',
    'reception_email' => '',

    // Curated public profiles. Copy only approved fields from the internal staff list.
    'clinicians' => [
        ['name' => 'Dr. Dean Huijsen', 'department' => 'Pediatrics', 'published' => true],
        ['name' => 'Dr. Raul Asencio', 'department' => 'Emergency', 'published' => true],
    ],
];
