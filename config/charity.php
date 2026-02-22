<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Overspending Policy
    |--------------------------------------------------------------------------
    |
    | strict   → Block when balance is insufficient
    | warn     → Allow but log warning
    | allow    → Allow silently
    |
    */

    'overspending_policy' => env('CHARITY_OVERSPENDING_POLICY', 'strict'),

];
