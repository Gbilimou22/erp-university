<?php

return [
    'overdue_reminders' => [
        'enabled' => env('FINANCE_OVERDUE_REMINDERS_ENABLED', false),
        'send_at' => env('FINANCE_OVERDUE_REMINDERS_SEND_AT', '09:00'),
        'establishment_name' => env('FINANCE_ESTABLISHMENT_NAME', env('APP_NAME', 'University ERP')),
    ],
];
