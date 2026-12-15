<?php

return [
    'approval_ttl_minutes' => (int) env('PASSWORD_RESET_APPROVAL_TTL_MINUTES', 60),
    'admin_emails' => env('PASSWORD_RESET_ADMIN_EMAILS'),
];
