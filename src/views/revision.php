<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirRolesVista(['profesor'], true, 'catalogo.php');
$pdo = getDbConnection();

$pendientes = listarMaterialesPendientes($pdo);
$totalPendientes = count($pendientes);

$idSeleccionado = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$seleccionado = null;
foreach ($pendientes as $p) {
    if ((int)$p['id_material'] === $idSeleccionado) {
        $seleccionado = $p;
        break;
    }
}
if (!$seleccionado && !empty($pendientes)) {
    $seleccionado = $pendientes[0];
}

$tituloPagina = 'Revisión de solicitudes';
$paginaActiva = 'revision';
$migaPan = 'Administración / <strong>Revisión de solicitudes</strong>';

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div class="eyebrow">Moderación de contenido</div>
        <div class="heading">
          <div>
            <h1>Solicitudes de publicación</h1>
            <p class="sub">Revisa el PDF enviado por estudiantes, ajusta sus datos si es necesario, apruébalo o elimínalo.</p>
          </div>
          <span class="tag gold"><?= (int)$totalPendientes ?> pendientes por revisar</span>
        </div>

        <div id="feedback-box" class="status-box pending" style="display:none; margin-bottom:16px;" role="alert"></div>

        <div class="panel">
          <div class="panelhead">
            <h2>Bandeja de entrada</h2>
          </div>

          <?php if (empty($pendientes)): ?>
            <div class="preview" style="min-height: 150px;">
              <strong>No hay solicitudes pendientes de revisión</strong>
              <span class="field-hint">Todas las aportaciones estudiantiles han sido atendidas.</span>
            </div>
          <?php else: ?>
            <?php foreach ($pendientes as $p): ?>
              <?php $activo = $seleccionado && (int)$seleccionado['id_material'] === (int)$p['id_material']; ?>
              <div class="row" style="<?= $activo ? 'border-color: var(--blue-600); background: var(--blue-50);' : '' ?>">
                <div class="fileicon">PDF</div>
                <div class="rowmain">
                  <strong><?= e($p['titulo']) ?></strong>
                  <small>Autor: <?= e($p['autor_nombre']) ?> · Tema: <?= e($p['tema_libre']) ?> · Enviado: <?= e(date('d/m/Y H:i', strtotime($p['fecha_envio']))) ?></small>
                </div>
                <div class="rowactions">
                  <a href="revision.php?id=<?= (int)$p['id_material'] ?>#panel-dictamen" class="btn <?= $activo ? 'btn-primary' : 'btn-secondary' ?>">
                    Revisar solicitud
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <?php if ($seleccionado): ?>
          <div class="form-layout" id="panel-dictamen">
            <div class="form-card">
              <div class="form-card-header">
                <h2>Revisión y edición de datos antes de aprobar</h2>
                <p>Puedes corregir el título, tema o descripción antes de publicarlo en el catálogo.</p>
              </div>

              <form id="form-moderacion" novalidate>
                <input type="hidden" name="id_material" value="<?= (int)$seleccionado['id_material'] ?>">
                <input type="hidden" name="version" value="<?= (int)$seleccionado['version'] ?>">

                <div class="form-grid">
                  <div class="form-group full">
                    <label for="edit_titulo">Título del material</label>
                    <div class="input-wrapper">
                      <span class="input-icon">📝</span>
                      <input id="edit_titulo" name="titulo" class="field with-icon" type="text" required maxlength="200" value="<?= e($seleccionado['titulo']) ?>">
                    </div>
                  </div>

                  <div class="form-group full">
                    <label for="edit_tema">Tema</label>
                    <div class="input-wrapper">
                      <span class="input-icon">🏷️</span>
                      <input id="edit_tema" name="tema_libre" class="field with-icon" type="text" required maxlength="150" value="<?= e($seleccionado['tema_libre']) ?>">
                    </div>
                  </div>

                  <div class="form-group full">
                    <label for="edit_desc">Descripción</label>
                    <textarea id="edit_desc" name="descripcion" class="field" required><?= e($seleccionado['descripcion']) ?></textarea>
                  </div>

                  <div class="form-group full" style="display: flex; flex-direction: row; gap: 10px; flex-wrap: wrap; margin-top: 6px;">
                    <button type="button" data-mod-accion="aprobar" class="btn btn-primary">✓ Aprobar y publicar</button>
                    <button type="button" data-mod-accion="guardar" class="btn btn-secondary">Guardar cambios</button>
                    <button type="button" data-mod-accion="eliminar" class="btn btn-danger">Eliminar definitivamente</button>
                  </div>
                </div>
              </form>
            </div>

            <aside class="guide-card">
              <h3>📄 Archivo adjunto</h3>
              <div class="preview" style="min-height: 200px; margin-bottom: 16px; padding: 16px; text-align:center;">
                <div style="font-size: 28px;">📑</div>
                <span><?= e($seleccionado['nombre_original']) ?></span>
                <a href="../api/recurso.php?id=<?= (int)$seleccionado['id_material'] ?>" target="_blank" rel="noopener" class="btn btn-secondary">Abrir PDF completo</a>
              </div>

              <h3>Criterios académicos</h3>
              <ul class="guide-list">
                <li><span class="guide-bullet">✓</span><div>Pertinente para Estructuras</div></li>
                <li><span class="guide-bullet">✓</span><div>Legible y completo</div></li>
                <li><span class="guide-bullet">✓</span><div>Descripción suficiente</div></li>
              </ul>
            </aside>
          </div>
        <?php endif; ?>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
