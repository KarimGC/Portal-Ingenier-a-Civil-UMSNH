<?php

declare(strict_types=1);

require_once __DIR__ . '/../repositories/usuario_repo.php';

function registrarCuenta(PDO $pdo, string $nombre, string $identificador, string $password): array
{
    $nombre = trim($nombre);
    $identificador = trim($identificador);

    if ($nombre === '' || mb_strlen($nombre) > 120) {
        throw new InvalidArgumentException('El nombre es obligatorio y debe tener máximo 120 caracteres.');
    }
    if ($identificador === '' || mb_strlen($identificador) > 100 || !preg_match('/^[a-zA-Z0-9._@-]+$/', $identificador)) {
        throw new InvalidArgumentException('El identificador de acceso es obligatorio y solo admite letras, números, puntos, guiones o @.');
    }
    if (mb_strlen($password) < 8) {
        throw new InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
    }

    if (buscarUsuarioPorIdentificador($pdo, $identificador)) {
        throw new OverflowException('El identificador de acceso ya se encuentra registrado.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = crearUsuario($pdo, $nombre, $identificador, $hash, 'primer_ingreso');

    return [
        'id_usuario' => $id,
        'nombre' => $nombre,
        'identificador_acceso' => $identificador,
        'rol' => 'primer_ingreso',
    ];
}

function iniciarSesionUsuario(PDO $pdo, string $identificador, string $password): array
{
    $identificador = trim($identificador);
    if ($identificador === '' || $password === '') {
        throw new InvalidArgumentException('Debes ingresar tu identificador y contraseña.');
    }

    $usuario = buscarUsuarioPorIdentificador($pdo, $identificador);
    if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
        throw new RuntimeException('Credenciales inválidas.');
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int)$usuario['id_usuario'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    unset($usuario['password_hash']);
    $usuario['es_admin_docente'] = esProfesorAdministrador($pdo, (int)$usuario['id_usuario']);
    return $usuario;
}

function cerrarSesionUsuario(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
}
