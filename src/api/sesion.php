<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../services/auth_service.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$accion = $_GET['accion'] ?? '';

try {
    $pdo = getDbConnection();

    if ($metodo === 'POST' && $accion === 'registro') {
        $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $cuenta = registrarCuenta(
            $pdo,
            (string)($body['nombre'] ?? ''),
            (string)($body['identificador_acceso'] ?? ''),
            (string)($body['password'] ?? '')
        );
        responderJson(201, ['ok' => true, 'cuenta' => $cuenta]);
    }

    if ($metodo === 'POST' && $accion === 'login') {
        $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $usuario = iniciarSesionUsuario(
            $pdo,
            (string)($body['identificador_acceso'] ?? ''),
            (string)($body['password'] ?? '')
        );
        responderJson(200, ['ok' => true, 'usuario' => $usuario, 'csrf_token' => obtenerCsrfToken()]);
    }

    if ($metodo === 'DELETE' || ($metodo === 'POST' && $accion === 'logout')) {
        exigirCsrfApi();
        cerrarSesionUsuario();
        responderJson(200, ['ok' => true]);
    }

    responderErrorApi(400, 'OPERACION_INVALIDA', 'Método o acción no soportada.');
} catch (InvalidArgumentException $e) {
    responderErrorApi(422, 'DATOS_INVALIDOS', $e->getMessage());
} catch (OverflowException $e) {
    responderErrorApi(409, 'CONFLICTO', $e->getMessage());
} catch (RuntimeException $e) {
    responderErrorApi(401, 'CREDENCIALES_INVALIDAS', $e->getMessage());
} catch (Throwable $e) {
    responderErrorApi(500, 'ERROR_INTERNO', 'No se pudo procesar la operación de sesión.');
}
