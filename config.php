<?php
declare(strict_types=1);

return [
    'db_host' => getenv('SLOTME_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('SLOTME_DB_PORT') ?: '3306',
    'db_name' => getenv('SLOTME_DB_NAME') ?: 'slotme',
    'db_user' => getenv('SLOTME_DB_USER') ?: 'root',
    'db_password' => getenv('SLOTME_DB_PASSWORD') ?: '',
    'email_enabled' => filter_var(getenv('SLOTME_EMAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'email_transport' => strtolower(getenv('SLOTME_EMAIL_TRANSPORT') ?: 'smtp'),
    'email_from_address' => getenv('SLOTME_EMAIL_FROM') ?: 'no-reply@slotme.local',
    'email_from_name' => getenv('SLOTME_EMAIL_FROM_NAME') ?: 'SlotMe',
    'smtp_host' => getenv('SLOTME_SMTP_HOST') ?: '127.0.0.1',
    'smtp_port' => (int)(getenv('SLOTME_SMTP_PORT') ?: '587'),
    'smtp_username' => getenv('SLOTME_SMTP_USERNAME') ?: '',
    'smtp_password' => getenv('SLOTME_SMTP_PASSWORD') ?: '',
    'smtp_encryption' => strtolower(getenv('SLOTME_SMTP_ENCRYPTION') ?: 'starttls'),
];
