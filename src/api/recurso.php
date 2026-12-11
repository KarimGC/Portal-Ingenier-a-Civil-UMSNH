<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';
require_once __DIR__ . '/../services/archivo_service.php';

$usuario = exigirSesionApi();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$descargar = isset($_GET['download']) && $_GET['download'] === '1';

if ($id <= 0) {
    responderErrorApi(400, 'ID_INVALIDO', 'Identificador de recurso inválido.');
}

try {
    $pdo = getDbConnection();
    $mat = obtenerMaterialConRecurso($pdo, $id);

    if (!$mat) {
        responderErrorApi(404, 'NO_ENCONTRADO', 'El recurso ya no está disponible.');
    }

    if ($mat['estado'] === 'pendiente' && empty($usuario['es_admin_docente'])) {
        responderErrorApi(403, 'SIN_PERMISO', 'No tienes autorización para consultar este archivo pendiente.');
    }

    entregarPdfProtegido($mat['clave_privada'], $mat['nombre_original'], $descargar);
} catch (Throwable $e) {
    responderErrorApi(500, 'ERROR_INTERNO', 'No se pudo servir el archivo PDF.');
}
