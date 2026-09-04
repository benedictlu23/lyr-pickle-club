<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Cancellation Window
    |--------------------------------------------------------------------------
    |
    | Hours before the booking starts during which customers are allowed to
    | cancel their booking. Defaults to 24 hours.
    |
    */

    'cancellation_window_hours' => (int) env('PICKLEBALL_CANCELLATION_HOURS', 24),

];
