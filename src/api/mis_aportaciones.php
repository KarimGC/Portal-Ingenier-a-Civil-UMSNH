<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirSesionApi();
if ($usuario['rol'] !== 'semestres_superiores') {
    responderErrorApi(403, 'SIN_PERMISO', 'Esta consulta corresponde a estudiantes de semestres superiores.');
}

try {
    $pdo = getDbConnection();
    $items = listarAportacionesPorAutor($pdo, (int)$usuario['id_usuario']);
    responderJson(200, ['ok' => true, 'items' => $items]);
} catch (Throwable $e) {
    responderErrorApi(500, 'ERROR_INTERNO', 'No se pudo consultar el historial de aportaciones.');
}
