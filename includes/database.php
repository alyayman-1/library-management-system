<?php
/** Shared MySQL connection for features backed by library_db. */
function library_db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) return $connection;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $host = getenv('LIBRARY_DB_HOST') ?: '127.0.0.1';
    $user = getenv('LIBRARY_DB_USER') ?: 'root';
    $password = getenv('LIBRARY_DB_PASSWORD') ?: '';
    $database = getenv('LIBRARY_DB_NAME') ?: 'library_db';
    $port = (int)(getenv('LIBRARY_DB_PORT') ?: 3306);
    $connection = new mysqli($host, $user, $password, $database, $port);
    $connection->set_charset('utf8mb4');
    return $connection;
}

function library_db_columns(mysqli $connection, string $table): array
{
    static $cache = [];
    if (!isset($cache[$table])) {
        if (!in_array($table, ['users','books','loans','fines','reservations','interlibrary_requests'], true)) {
            throw new InvalidArgumentException('Unknown library table.');
        }
        $columns = $connection->query('SHOW COLUMNS FROM `' . $table . '`')->fetch_all(MYSQLI_ASSOC);
        $cache[$table] = array_column($columns, 'Field');
    }
    return $cache[$table];
}

function library_db_column(mysqli $connection, string $table, array $choices): string
{
    $available = library_db_columns($connection, $table);
    foreach ($choices as $column) if (in_array($column, $available, true)) return $column;
    throw new RuntimeException('Database schema is missing a required column for ' . $table . '.');
}
