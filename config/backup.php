<?php

return [
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
    'timeout' => (int) env('BACKUP_TIMEOUT', 300),
];
