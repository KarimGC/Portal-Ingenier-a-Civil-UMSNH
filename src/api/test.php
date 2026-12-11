<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDbConnection();
    $row = $pdo->query('SELECT VERSION() AS mysql_version')->fetch();

    $tablasRequeridas = ['usuarios', 'designacion_administrativa', 'materiales', 'recursos', 'validaciones'];
    $existentes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $faltantes = array_values(array_diff($tablasRequeridas, $existentes));

    echo json_encode([
        'ok' => empty($faltantes),
        'mysql_version' => $row['mysql_version'] ?? null,
        'tablas_requeridas' => $tablasRequeridas,
        'tablas_faltantes' => $faltantes,
        'storage_escribible' => is_dir(APP_STORAGE_DIR) ? is_writable(APP_STORAGE_DIR) : is_writable(dirname(APP_STORAGE_DIR)),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'No se pudo conectar o verificar el esquema de la base de datos.',
    ], JSON_UNESCAPED_UNICODE);
}
