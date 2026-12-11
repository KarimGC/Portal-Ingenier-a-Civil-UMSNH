<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';
require_once __DIR__ . '/../services/moderacion_service.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $usuario = exigirSesionApi();
    if (empty($usuario['es_admin_docente'])) {
        responderErrorApi(403, 'SIN_PERMISO', 'Solo el profesor administrador puede acceder a moderación.');
    }

    $pdo = getDbConnection();

    if ($metodo === 'GET') {
        $pendientes = listarMaterialesPendientes($pdo);
        responderJson(200, ['ok' => true, 'items' => $pendientes]);
    }

    if ($metodo === 'POST') {
        exigirCsrfApi();
        $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $accion = (string)($body['accion'] ?? '');
        $idMaterial = (int)($body['id_material'] ?? 0);
        $version = (int)($body['version'] ?? 0);

        if ($idMaterial <= 0) {
            responderErrorApi(400, 'ID_INVALIDO', 'Identificador de material inválido.');
        }

        if ($accion === 'aprobar') {
            $res = aprobarMaterialPendiente($pdo, $usuario, $idMaterial, $version, $body);
            responderJson(200, ['ok' => true] + $res);
        }

        if ($accion === 'guardar') {
            $res = actualizarMetadatosPendiente($pdo, $usuario, $idMaterial, $version, $body);
            responderJson(200, ['ok' => true] + $res);
        }

        if ($accion === 'eliminar') {
            eliminarMaterialDefinitivo($pdo, $usuario, $idMaterial, $version);
            responderJson(200, ['ok' => true]);
        }

        responderErrorApi(400, 'ACCION_INVALIDA', 'Acción de moderación no reconocida.');
    }

    responderErrorApi(405, 'METODO_NO_PERMITIDO', 'Método HTTP no permitido.');
} catch (InvalidArgumentException $e) {
    responderErrorApi(422, 'DATOS_INVALIDOS', $e->getMessage());
} catch (DomainException $e) {
    responderErrorApi(403, 'SIN_PERMISO', $e->getMessage());
} catch (OverflowException $e) {
    responderErrorApi(409, 'CONFLICTO_ESTADO', $e->getMessage());
} catch (OutOfBoundsException $e) {
    responderErrorApi(404, 'NO_ENCONTRADO', $e->getMessage());
} catch (Throwable $e) {
    responderErrorApi(500, 'ERROR_INTERNO', 'No se pudo procesar la operación de moderación.');
}
