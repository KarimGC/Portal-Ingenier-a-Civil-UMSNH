<?php

declare(strict_types=1);

function listarMaterialesPublicados(PDO $pdo, string $titulo = '', int $pagina = 1, int $porPagina = 9): array
{
    $pagina = max(1, $pagina);
    $offset = ($pagina - 1) * $porPagina;

    $where = 'WHERE m.estado = "publicado"';
    $params = [];
    if ($titulo !== '') {
        $where .= ' AND m.titulo LIKE :titulo';
        $params[':titulo'] = '%' . $titulo . '%';
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM materiales m {$where}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT m.id_material, m.titulo, m.descripcion, m.tema_libre, m.tipo_aportante, m.estado,
                   m.fecha_envio, m.fecha_publicacion, u.nombre AS autor_nombre,
                   r.nombre_original, r.tamano_bytes
            FROM materiales m
            INNER JOIN usuarios u ON u.id_usuario = m.id_autor
            INNER JOIN recursos r ON r.id_material = m.id_material
            {$where}
            ORDER BY COALESCE(m.fecha_publicacion, m.fecha_envio) DESC, m.id_material DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'items' => $stmt->fetchAll(),
        'total' => $total,
        'pagina' => $pagina,
        'total_paginas' => max(1, (int)ceil($total / $porPagina)),
    ];
}

function obtenerMaterialConRecurso(PDO $pdo, int $idMaterial): ?array
{
    $sql = "SELECT m.id_material, m.id_autor, m.titulo, m.descripcion, m.tema_libre, m.tipo_aportante,
                   m.estado, m.version, m.fecha_envio, m.fecha_publicacion,
                   u.nombre AS autor_nombre,
                   r.id_recurso, r.nombre_original, r.clave_privada, r.tipo_mime, r.tamano_bytes, r.huella_sha256
            FROM materiales m
            INNER JOIN usuarios u ON u.id_usuario = m.id_autor
            INNER JOIN recursos r ON r.id_material = m.id_material
            WHERE m.id_material = :id
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idMaterial]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function obtenerMaterialPorClaveOperacion(PDO $pdo, int $idAutor, string $claveOperacion): ?array
{
    $stmt = $pdo->prepare('SELECT id_material, titulo, tema_libre, descripcion, estado, version FROM materiales WHERE id_autor = :autor AND clave_operacion = :clave LIMIT 1');
    $stmt->execute([
        ':autor' => $idAutor,
        ':clave' => $claveOperacion,
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function listarAportacionesPorAutor(PDO $pdo, int $idAutor): array
{
    $sql = "SELECT m.id_material, m.titulo, m.tema_libre, m.estado, m.fecha_envio, m.fecha_publicacion
            FROM materiales m
            WHERE m.id_autor = :autor
            ORDER BY m.fecha_envio DESC, m.id_material DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':autor' => $idAutor]);
    return $stmt->fetchAll();
}

function listarMaterialesPendientes(PDO $pdo): array
{
    $sql = "SELECT m.id_material, m.titulo, m.descripcion, m.tema_libre, m.estado, m.version, m.fecha_envio,
                   u.nombre AS autor_nombre, r.nombre_original, r.tamano_bytes
            FROM materiales m
            INNER JOIN usuarios u ON u.id_usuario = m.id_autor
            INNER JOIN recursos r ON r.id_material = m.id_material
            WHERE m.estado = 'pendiente'
            ORDER BY m.fecha_envio ASC, m.id_material ASC";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function contarPendientes(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM materiales WHERE estado = 'pendiente'")->fetchColumn();
}
