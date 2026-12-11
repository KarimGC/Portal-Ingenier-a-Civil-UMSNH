<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';
require_once __DIR__ . '/../services/material_service.php';
require_once __DIR__ . '/../services/moderacion_service.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $usuario = exigirSesionApi();
    $pdo = getDbConnection();

    if ($metodo === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id > 0) {
            $mat = obtenerMaterialConRecurso($pdo, $id);
            if (!$mat) {
                responderErrorApi(404, 'NO_ENCONTRADO', 'El material no existe o fue eliminado.');
            }
            if ($mat['estado'] === 'pendiente' && empty($usuario['es_admin_docente'])) {
                responderErrorApi(404, 'NO_VISIBLE', 'El material no está disponible.');
            }
            unset($mat['clave_privada']);
            responderJson(200, ['ok' => true, 'material' => $mat]);
        }

        $titulo = trim((string)($_GET['titulo'] ?? ''));
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $resultado = listarMaterialesPublicados($pdo, $titulo, $pagina, APP_PAGE_SIZE);
        responderJson(200, ['ok' => true] + $resultado);
    }

    if ($metodo === 'POST') {
        exigirCsrfApi();
        $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
            throw new LengthException('La carga supera el límite máximo permitido por el servidor (post_max_size / 10 MB).');
        }
        $res = crearMaterialConArchivo($pdo, $usuario, $_POST, $_FILES['archivo'] ?? []);
        responderJson($res['reintento'] ? 200 : 201, ['ok' => true] + $res);
    }

    if ($metodo === 'DELETE') {
        exigirCsrfApi();
        $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $id = (int)($body['id_material'] ?? ($_GET['id'] ?? 0));
        $version = (int)($body['version'] ?? 0);
        if ($id <= 0) {
            responderErrorApi(400, 'ID_INVALIDO', 'Identificador de material inválido.');
        }
        eliminarMaterialDefinitivo($pdo, $usuario, $id, $version);
        responderJson(200, ['ok' => true]);
    }

    responderErrorApi(405, 'METODO_NO_PERMITIDO', 'Método HTTP no permitido.');
} catch (InvalidArgumentException $e) {
    responderErrorApi(422, 'VALIDACION_FALLIDA', $e->getMessage());
} catch (LengthException $e) {
    responderErrorApi(413, 'ARCHIVO_EXCEDIDO', $e->getMessage());
} catch (DomainException $e) {
    $status = str_contains($e->getMessage(), 'PDF') ? 422 : 403;
    responderErrorApi($status, 'REGLA_NEGOCIO', $e->getMessage());
} catch (OverflowException $e) {
    responderErrorApi(409, 'CONFLICTO_OPERACION', $e->getMessage());
} catch (OutOfBoundsException $e) {
    responderErrorApi(404, 'NO_ENCONTRADO', $e->getMessage());
} catch (Throwable $e) {
    responderErrorApi(500, 'ERROR_INTERNO', 'Ocurrió un error al procesar el material.');
}
