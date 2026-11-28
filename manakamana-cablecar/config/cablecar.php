<?php

declare(strict_types=1);

return [
    'operator_name' => env('CABLECAR_OPERATOR', 'Manakamana Cable Car'),
    'operator_pan' => env('CABLECAR_PAN', ''),
    'operator_address' => env('CABLECAR_ADDRESS', 'Kurintar, Chitwan, Nepal'),
    'support_phone' => env('CABLECAR_PHONE', ''),

    'stations' => [
        'base' => env('CABLECAR_BASE_STATION', 'Kurintar (Base Station)'),
        'top' => env('CABLECAR_TOP_STATION', 'Manakamana (Top Station)'),
    ],

    // Prices are stored in paisa. VAT is treated as included in the fare.
    'currency' => 'NPR',
    'vat_rate' => (float) env('CABLECAR_VAT_RATE', 13),

    // How many days after the travel date the return (second) leg of a round trip stays valid.
    'return_grace_days' => (int) env('CABLECAR_RETURN_GRACE_DAYS', 0),

    // How many days in advance a ticket may be sold.
    'max_advance_days' => (int) env('CABLECAR_MAX_ADVANCE_DAYS', 30),

    // Max passengers per booking (protects against fat-finger errors).
    'max_passengers_per_booking' => (int) env('CABLECAR_MAX_PAX', 100),

    // Minutes after sale during which counter staff may cancel their own unused booking.
    'self_cancel_window_minutes' => (int) env('CABLECAR_SELF_CANCEL_MINUTES', 15),

];
