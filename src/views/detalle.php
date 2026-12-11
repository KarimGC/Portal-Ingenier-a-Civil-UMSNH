<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirSesionVista('login.php');
$pdo = getDbConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$material = $id > 0 ? obtenerMaterialConRecurso($pdo, $id) : null;

$esAdmin = !empty($usuario['es_admin_docente']);
$rol = $usuario['rol'];

if (!$material || ($material['estado'] === 'pendiente' && !$esAdmin)) {
    header('Location: catalogo.php');
    exit;
}

$totalPendientes = $esAdmin ? contarPendientes($pdo) : 0;
$tituloPagina = $material['titulo'];
$paginaActiva = 'catalogo';
$migaPan = 'Catálogo / <strong>' . e($material['titulo']) . '</strong>';

$tamanoMb = number_format(((int)$material['tamano_bytes']) / 1048576, 2);
$fechaPub = $material['fecha_publicacion'] ?: $material['fecha_envio'];

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div style="margin-bottom: 18px;">
          <a href="catalogo.php" class="btn btn-secondary">← Volver al catálogo</a>
        </div>

        <div id="feedback-box" class="status-box pending" style="display:none; margin-bottom:16px;" role="alert"></div>

        <div class="form-layout">
          <div class="form-card">
            <span class="tag"><?= e($material['tema_libre']) ?></span>
            <h1 style="font-size: 24px; margin: 10px 0 8px;"><?= e($material['titulo']) ?></h1>
            <p class="sub" style="margin-bottom: 20px;"><?= nl2br(e($material['descripcion'])) ?></p>

            <div class="preview">
              <div style="font-size: 32px;">📄</div>
              <span><?= e($material['nombre_original']) ?></span>
              <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
                <a href="../api/recurso.php?id=<?= (int)$material['id_material'] ?>" target="_blank" rel="noopener" class="btn btn-primary">Abrir PDF</a>
                <a href="../api/recurso.php?id=<?= (int)$material['id_material'] ?>&download=1" class="btn btn-secondary">Descargar PDF</a>
              </div>
            </div>
          </div>

          <div style="display: grid; gap: 18px;">
            <div class="guide-card">
              <h3>Ficha técnica</h3>
              <ul class="guide-list">
                <li><span class="guide-bullet">i</span><div><strong>Autor:</strong> <?= e($material['autor_nombre']) ?></div></li>
                <li><span class="guide-bullet">📅</span><div><strong>Publicado:</strong> <?= e(date('d/m/Y H:i', strtotime($fechaPub))) ?></div></li>
                <li><span class="guide-bullet">📁</span><div><strong>Formato:</strong> PDF (<?= e($tamanoMb) ?> MB)</div></li>
              </ul>
            </div>

            <?php if ($rol === 'profesor'): ?>
              <div class="guide-card" id="eliminar" style="border-color: #fca5a5; border-top-color: #dc2626;">
                <h3 style="color: var(--red-tx);">Control docente</h3>
                <p class="field-hint" style="margin-bottom: 12px;">La eliminación borra definitivamente el PDF y sus registros sin conservar historial.</p>
                <button type="button"
                        id="btn-eliminar-material"
                        data-id="<?= (int)$material['id_material'] ?>"
                        data-version="<?= (int)$material['version'] ?>"
                        class="btn btn-danger"
                        style="width: 100%;">
                  Eliminar publicación definitivamente
                </button>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
