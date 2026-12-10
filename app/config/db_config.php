<?php
/**
 * Cấu hình kết nối Cơ sở dữ liệu (MySQL PDO chính + SQLite PDO dự phòng tự động)
 */
return [
    'driver' => getenv('KC_DB_DRIVER') ?: 'mysql',
    'mysql' => [
        'host' => getenv('KC_DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('KC_DB_PORT') ?: 3306),
        'dbname' => getenv('KC_DB_NAME') ?: 'kidcare_ai_db',
        'username' => getenv('KC_DB_USER') ?: 'root',
        'password' => getenv('KC_DB_PASS') !== false ? getenv('KC_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'sqlite' => [
        'path' => getenv('KC_SQLITE_PATH') ?: (APP_PATH . '/data/kidcare.sqlite'),
    ],
];
// dũng