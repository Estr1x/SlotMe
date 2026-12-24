<?php
declare(strict_types=1);

return [
    'db_host' => getenv('SLOTME_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('SLOTME_DB_PORT') ?: '3306',
    'db_name' => getenv('SLOTME_DB_NAME') ?: 'slotme',
    'db_user' => getenv('SLOTME_DB_USER') ?: 'root',
    'db_password' => getenv('SLOTME_DB_PASSWORD') ?: '',
];
