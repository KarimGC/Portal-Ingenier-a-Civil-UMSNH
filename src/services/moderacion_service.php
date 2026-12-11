<?php

declare(strict_types=1);

require_once __DIR__ . '/../repositories/material_repo.php';
require_once __DIR__ . '/../repositories/validacion_repo.php';
require_once __DIR__ . '/archivo_service.php';

function actualizarMetadatosPendiente(PDO $pdo, array $actor, int $idMaterial, int $versionEsperada, array $datos): array
{
    if (empty($actor['es_admin_docente'])) {
        throw new DomainException('Solo el profesor administrador puede editar materiales pendientes.');
    }

    $titulo = trim((string)($datos['titulo'] ?? ''));
    $temaLibre = trim((string)($datos['tema_libre'] ?? ''));
    $descripcion = trim((string)($datos['descripcion'] ?? ''));

    if ($titulo === '' || mb_strlen($titulo) > 200 || $temaLibre === '' || mb_strlen($temaLibre) > 150 || $descripcion === '') {
        throw new InvalidArgumentException('Título, tema y descripción son obligatorios.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_material, estado, version FROM materiales WHERE id_material = :id FOR UPDATE');
        $stmt->execute([':id' => $idMaterial]);
        $mat = $stmt->fetch();

        if (!$mat) {
            throw new OutOfBoundsException('El material no existe o ya fue eliminado.');
        }
        if ($mat['estado'] !== 'pendiente' || (int)$mat['version'] !== $versionEsperada) {
            throw new OverflowException('El material cambió de estado o versión. Recarga la bandeja.');
        }

        $upd = $pdo->prepare('UPDATE materiales SET titulo = :t, tema_libre = :tema, descripcion = :d, version = version + 1 WHERE id_material = :id');
        $upd->execute([
            ':t' => $titulo,
            ':tema' => $temaLibre,
            ':d' => $descripcion,
            ':id' => $idMaterial,
        ]);

        $pdo->commit();
        return ['id_material' => $idMaterial, 'version' => $versionEsperada + 1];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function aprobarMaterialPendiente(PDO $pdo, array $actor, int $idMaterial, int $versionEsperada, ?array $edicion = null): array
{
    if (empty($actor['es_admin_docente'])) {
        throw new DomainException('Solo el profesor administrador puede aprobar solicitudes.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_material, id_autor, titulo, tema_libre, descripcion, estado, version FROM materiales WHERE id_material = :id FOR UPDATE');
        $stmt->execute([':id' => $idMaterial]);
        $mat = $stmt->fetch();

        if (!$mat) {
            throw new OutOfBoundsException('El material no existe o fue eliminado.');
        }
        if ($mat['estado'] !== 'pendiente') {
            throw new OverflowException('Este material ya fue procesado anteriormente.');
        }
        if ($versionEsperada > 0 && (int)$mat['version'] !== $versionEsperada) {
            throw new OverflowException('Conflicto de versión concurrente. Actualiza la página.');
        }

        $titulo = $edicion && isset($edicion['titulo']) ? trim((string)$edicion['titulo']) : $mat['titulo'];
        $tema = $edicion && isset($edicion['tema_libre']) ? trim((string)$edicion['tema_libre']) : $mat['tema_libre'];
        $desc = $edicion && isset($edicion['descripcion']) ? trim((string)$edicion['descripcion']) : $mat['descripcion'];

        if ($titulo === '' || $tema === '' || $desc === '') {
            throw new InvalidArgumentException('Título, tema y descripción son obligatorios.');
        }

        $upd = $pdo->prepare(
            'UPDATE materiales
             SET titulo = :t, tema_libre = :tema, descripcion = :d, estado = "publicado", fecha_publicacion = NOW(), version = version + 1
             WHERE id_material = :id'
        );
        $upd->execute([
            ':t' => $titulo,
            ':tema' => $tema,
            ':d' => $desc,
            ':id' => $idMaterial,
        ]);

        registrarValidacion($pdo, $idMaterial, (int)$actor['id_usuario']);

        $pdo->commit();
        return ['id_material' => $idMaterial, 'estado' => 'publicado'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function eliminarMaterialDefinitivo(PDO $pdo, array $actor, int $idMaterial, int $versionEsperada = 0): void
{
    $pdo->beginTransaction();
    $clavePrivada = null;

    try {
        $sql = 'SELECT m.id_material, m.estado, m.version, r.clave_privada
                FROM materiales m
                INNER JOIN recursos r ON r.id_material = m.id_material
                WHERE m.id_material = :id FOR UPDATE';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idMaterial]);
        $mat = $stmt->fetch();

        if (!$mat) {
            throw new OutOfBoundsException('El material no existe o ya fue eliminado.');
        }

        if ($versionEsperada > 0 && (int)$mat['version'] !== $versionEsperada) {
            throw new OverflowException('El material fue modificado concurrentemente. Recarga e inténtalo de nuevo.');
        }

        $esAdmin = !empty($actor['es_admin_docente']);
        $esProfesor = ($actor['rol'] === 'profesor');

        if ($mat['estado'] === 'pendiente' && !$esAdmin) {
            throw new DomainException('Solo el profesor administrador puede eliminar materiales pendientes.');
        }
        if ($mat['estado'] === 'publicado' && !$esProfesor) {
            throw new DomainException('Solo los profesores pueden eliminar materiales publicados.');
        }

        $clavePrivada = $mat['clave_privada'];

        $del = $pdo->prepare('DELETE FROM materiales WHERE id_material = :id');
        $del->execute([':id' => $idMaterial]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if ($clavePrivada !== null) {
        eliminarArchivoPrivado($clavePrivada);
    }
}
