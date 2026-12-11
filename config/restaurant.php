<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Restaurant-Only Mode
    |--------------------------------------------------------------------------
    |
    | This system runs for one restaurant branch only. Every query, setting and
    | new record uses this branch ID. Change it only if the restaurant branch
    | changes in the branches table.
    |
    */

    'branch_id' => (int) env('RESTAURANT_BRANCH_ID', 2),

];
