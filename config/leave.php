<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum Consecutive Leave Days
    |--------------------------------------------------------------------------
    |
    | The maximum number of payable days a single application may contain.
    |
    */

    'max_consecutive_days' => (int) env('LEAVE_MAX_CONSECUTIVE_DAYS', 15),

    /*
    |--------------------------------------------------------------------------
    | Attachment Disk
    |--------------------------------------------------------------------------
    */

    'attachment_disk' => env('LEAVE_ATTACHMENT_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Default Weekend Days
    |--------------------------------------------------------------------------
    |
    | Carbon dayOfWeek values used when an employee has no employment record
    | with configured weekend days. Sunday = 0, Saturday = 6.
    |
    */

    'default_weekend_days' => [5, 6],

];
