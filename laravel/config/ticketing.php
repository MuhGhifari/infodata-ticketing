<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business hours
    |--------------------------------------------------------------------------
    |
    | Used for priorities whose SLA is measured in business days (ISO weekdays).
    |
    */

    'business_hours' => ['start' => '08:00', 'end' => '17:00', 'days' => [1, 2, 3, 4, 5]],

    /*
    |--------------------------------------------------------------------------
    | SLA warnings
    |--------------------------------------------------------------------------
    |
    | A ticket is "Hampir lewat SLA" once this share of its SLA time is used.
    |
    */

    'at_risk_ratio' => 0.75,

    'pause_sla_in_waiting' => true,

];
