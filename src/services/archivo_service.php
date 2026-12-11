<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

function validarYGuardarPdfPrivado(array $archivo): array
{
    if (!isset($archivo['error']) || is_array($archivo['error'])) {
        throw new InvalidArgumentException('Archivo no válido.');
    }

    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new LengthException('El archivo excede el tamaño máximo permitido de 10 MB.');
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo recibir el archivo PDF.');
    }

    $tamano = (int)($archivo['size'] ?? 0);
    if ($tamano <= 0 || $tamano > APP_MAX_PDF_BYTES) {
        throw new LengthException('El archivo PDF debe pesar entre 1 byte y 10 MB (10 000 000 bytes).');
    }

    $tmpPath = $archivo['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Origen de carga no válido.');
    }

    $fh = fopen($tmpPath, 'rb');
    $header = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($header !== '%PDF-') {
        throw new DomainException('El contenido del archivo no corresponde a un documento PDF válido.');
    }

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath) ?: '';
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            throw new DomainException('El tipo real del archivo debe ser application/pdf.');
        }
    }

    if (!is_dir(APP_STORAGE_DIR) && !mkdir(APP_STORAGE_DIR, 0750, true) && !is_dir(APP_STORAGE_DIR)) {
        throw new RuntimeException('No se pudo crear el directorio de almacenamiento.');
    }
    if (!is_dir(APP_TMP_DIR) && !mkdir(APP_TMP_DIR, 0750, true) && !is_dir(APP_TMP_DIR)) {
        throw new RuntimeException('No se pudo crear el directorio temporal.');
    }
    if (!is_writable(APP_STORAGE_DIR) || !is_writable(APP_TMP_DIR)) {
        throw new RuntimeException('El directorio storage no tiene permisos de escritura.');
    }

    $clavePrivada = bin2hex(random_bytes(24)) . '.pdf';
    $rutaTemporal = APP_TMP_DIR . '/tmp_' . $clavePrivada;
    $rutaDefinitiva = APP_STORAGE_DIR . '/' . $clavePrivada;

    if (!move_uploaded_file($tmpPath, $rutaTemporal)) {
        throw new RuntimeException('No se pudo almacenar temporalmente el archivo.');
    }

    $huella = hash_file('sha256', $rutaTemporal);
    if (!rename($rutaTemporal, $rutaDefinitiva)) {
        @unlink($rutaTemporal);
        throw new RuntimeException('No se pudo finalizar el almacenamiento privado del archivo.');
    }

    return [
        'nombre_original' => basename((string)($archivo['name'] ?? 'documento.pdf')),
        'clave_privada' => $clavePrivada,
        'tipo_mime' => 'application/pdf',
        'tamano_bytes' => $tamano,
        'huella_sha256' => $huella,
        'ruta_fisica' => $rutaDefinitiva,
    ];
}

function eliminarArchivoPrivado(string $clavePrivada): void
{
    $segura = basename($clavePrivada);
    $ruta = APP_STORAGE_DIR . '/' . $segura;
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

function entregarPdfProtegido(string $clavePrivada, string $nombreDescarga, bool $descargar = false): void
{
    $segura = basename($clavePrivada);
    $ruta = APP_STORAGE_DIR . '/' . $segura;
    if (!is_file($ruta)) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => ['codigo' => 'ARCHIVO_AUSENTE', 'mensaje' => 'El archivo físico no está disponible.']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $disposicion = $descargar ? 'attachment' : 'inline';
    $nombreLimpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreDescarga) ?: 'recurso.pdf';

    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($ruta));
    header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreLimpio . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');

    readfile($ruta);
    exit;
}
