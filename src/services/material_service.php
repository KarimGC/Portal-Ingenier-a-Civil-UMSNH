<?php

declare(strict_types=1);

require_once __DIR__ . '/../repositories/material_repo.php';
require_once __DIR__ . '/archivo_service.php';

function crearMaterialConArchivo(PDO $pdo, array $usuario, array $datos, array $archivo): array
{
    $rol = $usuario['rol'];
    if (!in_array($rol, ['semestres_superiores', 'profesor'], true)) {
        throw new DomainException('Tu rol no tiene permiso para enviar o publicar materiales.');
    }

    $titulo = trim((string)($datos['titulo'] ?? ''));
    $temaLibre = trim((string)($datos['tema_libre'] ?? ''));
    $descripcion = trim((string)($datos['descripcion'] ?? ''));
    $claveOp = trim((string)($datos['clave_operacion'] ?? ''));

    if ($titulo === '' || mb_strlen($titulo) > 200) {
        throw new InvalidArgumentException('El título es obligatorio (máximo 200 caracteres).');
    }
    if ($temaLibre === '' || mb_strlen($temaLibre) > 150) {
        throw new InvalidArgumentException('El tema de Estructuras es obligatorio (máximo 150 caracteres).');
    }
    if ($descripcion === '') {
        throw new InvalidArgumentException('La descripción es obligatoria.');
    }
    if ($claveOp === '' || mb_strlen($claveOp) > 128) {
        $claveOp = bin2hex(random_bytes(16));
    }

    $idAutor = (int)$usuario['id_usuario'];

    $existente = obtenerMaterialPorClaveOperacion($pdo, $idAutor, $claveOp);
    if ($existente) {
        if ($existente['titulo'] !== $titulo || $existente['tema_libre'] !== $temaLibre || $existente['descripcion'] !== $descripcion) {
            throw new OverflowException('La clave de operación ya fue usada con datos distintos.');
        }
        return [
            'id_material' => (int)$existente['id_material'],
            'estado' => $existente['estado'],
            'reintento' => true,
        ];
    }

    $infoArchivo = validarYGuardarPdfPrivado($archivo);

    $tipoAportante = $rol === 'profesor' ? 'profesor' : 'estudiante';
    $estadoInicial = $rol === 'profesor' ? 'publicado' : 'pendiente';
    $fechaPub = $estadoInicial === 'publicado' ? date('Y-m-d H:i:s') : null;

    try {
        $pdo->beginTransaction();

        $stmtMat = $pdo->prepare(
            'INSERT INTO materiales (id_autor, titulo, descripcion, tema_libre, tipo_aportante, estado, version, clave_operacion, fecha_publicacion)
             VALUES (:autor, :titulo, :desc, :tema, :tipo, :estado, 1, :clave, :fpub)'
        );
        $stmtMat->execute([
            ':autor' => $idAutor,
            ':titulo' => $titulo,
            ':desc' => $descripcion,
            ':tema' => $temaLibre,
            ':tipo' => $tipoAportante,
            ':estado' => $estadoInicial,
            ':clave' => $claveOp,
            ':fpub' => $fechaPub,
        ]);
        $idMaterial = (int)$pdo->lastInsertId();

        $stmtRec = $pdo->prepare(
            'INSERT INTO recursos (id_material, nombre_original, clave_privada, tipo_mime, tamano_bytes, huella_sha256)
             VALUES (:mat, :orig, :clave, :mime, :tam, :hash)'
        );
        $stmtRec->execute([
            ':mat' => $idMaterial,
            ':orig' => $infoArchivo['nombre_original'],
            ':clave' => $infoArchivo['clave_privada'],
            ':mime' => $infoArchivo['tipo_mime'],
            ':tam' => $infoArchivo['tamano_bytes'],
            ':hash' => $infoArchivo['huella_sha256'],
        ]);

        $pdo->commit();

        return [
            'id_material' => $idMaterial,
            'estado' => $estadoInicial,
            'reintento' => false,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        eliminarArchivoPrivado($infoArchivo['clave_privada']);
        throw $e;
    }
}
