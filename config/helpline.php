<?php

return [
    'is_active' => filter_var(env('HELPLINE_ACTIVE', true), FILTER_VALIDATE_BOOLEAN),
    'company_name' => env('HELPLINE_COMPANY', env('HELPLINE_COMPANY_NAME', 'Fablead Developers Technolab')),
    'phone' => env('HELPLINE_PHONE', '+91 9824734531'),
    'whatsapp_support' => env('HELPLINE_WHATSAPP', '+91 9824734531'),
    'email' => env('HELPLINE_EMAIL', 'info@fableadtechnolabs.com'),
    'monday_friday_timing' => env('HELPLINE_MON_FRI_TIMING', '10:00 AM – 6:00 PM'),
    'saturday_timing' => env('HELPLINE_SATURDAY_TIMING', '10:00 AM – 1:00 PM'),
    'sunday_timing' => env('HELPLINE_SUNDAY_TIMING', 'Closed'),
];
