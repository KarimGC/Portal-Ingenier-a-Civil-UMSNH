<?php

declare(strict_types=1);

function buscarUsuarioPorIdentificador(PDO $pdo, string $identificador): ?array
{
    $stmt = $pdo->prepare('SELECT id_usuario, nombre, identificador_acceso, password_hash, rol, fecha_registro FROM usuarios WHERE identificador_acceso = :id LIMIT 1');
    $stmt->execute([':id' => $identificador]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function buscarUsuarioPorId(PDO $pdo, int $idUsuario): ?array
{
    $stmt = $pdo->prepare('SELECT id_usuario, nombre, identificador_acceso, rol, fecha_registro FROM usuarios WHERE id_usuario = :id LIMIT 1');
    $stmt->execute([':id' => $idUsuario]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function crearUsuario(PDO $pdo, string $nombre, string $identificador, string $passwordHash, string $rol = 'primer_ingreso'): int
{
    $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, identificador_acceso, password_hash, rol) VALUES (:nombre, :identificador, :hash, :rol)');
    $stmt->execute([
        ':nombre' => $nombre,
        ':identificador' => $identificador,
        ':hash' => $passwordHash,
        ':rol' => $rol,
    ]);
    return (int)$pdo->lastInsertId();
}

function esProfesorAdministrador(PDO $pdo, int $idUsuario): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM designacion_administrativa da INNER JOIN usuarios u ON u.id_usuario = da.id_profesor WHERE da.id_designacion = 1 AND da.id_profesor = :id AND u.rol = "profesor" LIMIT 1');
    $stmt->execute([':id' => $idUsuario]);
    return (bool)$stmt->fetchColumn();
}
