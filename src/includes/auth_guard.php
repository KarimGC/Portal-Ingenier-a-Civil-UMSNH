<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../repositories/usuario_repo.php';

function obtenerCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificarCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function usuarioActual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    static $cache = null;
    if ($cache !== null && (int)$cache['id_usuario'] === (int)$_SESSION['usuario_id']) {
        return $cache;
    }

    try {
        $pdo = getDbConnection();
        $usuario = buscarUsuarioPorId($pdo, (int)$_SESSION['usuario_id']);
        if (!$usuario) {
            unset($_SESSION['usuario_id']);
            return null;
        }
        $usuario['es_admin_docente'] = esProfesorAdministrador($pdo, (int)$usuario['id_usuario']);
        $cache = $usuario;
        return $cache;
    } catch (Throwable $e) {
        return null;
    }
}

function exigirSesionVista(string $loginPath = 'login.php'): array
{
    $usuario = usuarioActual();
    if (!$usuario) {
        header('Location: ' . $loginPath);
        exit;
    }
    return $usuario;
}

function exigirRolesVista(array $rolesPermitidos, bool $requiereAdminDocente = false, string $redirectPath = 'catalogo.php'): array
{
    $usuario = exigirSesionVista('login.php');
    if (!in_array($usuario['rol'], $rolesPermitidos, true)) {
        header('Location: ' . $redirectPath);
        exit;
    }
    if ($requiereAdminDocente && empty($usuario['es_admin_docente'])) {
        header('Location: ' . $redirectPath);
        exit;
    }
    return $usuario;
}

function responderJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function responderErrorApi(int $status, string $codigo, string $mensaje): void
{
    responderJson($status, [
        'ok' => false,
        'error' => [
            'codigo' => $codigo,
            'mensaje' => $mensaje,
            'solicitud_id' => bin2hex(random_bytes(8)),
        ],
    ]);
}

function exigirSesionApi(): array
{
    $usuario = usuarioActual();
    if (!$usuario) {
        responderErrorApi(401, 'NO_AUTENTICADO', 'Debes iniciar sesión para realizar esta operación.');
    }
    return $usuario;
}

function exigirCsrfApi(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    if (!verificarCsrfToken($token)) {
        responderErrorApi(403, 'CSRF_INVALIDO', 'Token de seguridad inválido o expirado. Recarga la página e inténtalo de nuevo.');
    }
}

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inicialesUsuario(string $nombre): string
{
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        if ($p !== '') {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1));
        }
    }
    return $ini !== '' ? $ini : 'AE';
}

function etiquetaRol(array $usuario): string
{
    if (!empty($usuario['es_admin_docente'])) {
        return 'Profesor administrador';
    }
    return match ($usuario['rol']) {
        'primer_ingreso' => 'Estudiante · Primer ingreso',
        'semestres_superiores' => 'Semestres superiores',
        'profesor' => 'Profesor',
        default => 'Usuario',
    };
}
