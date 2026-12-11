<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirRolesVista(['profesor'], false, 'catalogo.php');
$pdo = getDbConnection();
$esAdmin = !empty($usuario['es_admin_docente']);
$totalPendientes = $esAdmin ? contarPendientes($pdo) : 0;

$tituloPagina = 'Publicar material';
$paginaActiva = 'publicar';
$migaPan = ($esAdmin ? 'Administración' : 'Portal académico') . ' / <strong>Publicar material</strong>';

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div class="eyebrow">Publicación directa</div>
        <div class="heading">
          <div>
            <h1>Publicar material docente</h1>
            <p class="sub">Sube recursos oficiales de la asignatura directamente al catálogo público.</p>
          </div>
        </div>

        <div id="feedback-box" class="status-box pending" style="display:none; margin-bottom:16px;" role="alert"></div>

        <div class="form-layout">
          <div class="form-card">
            <div class="form-card-header">
              <h2>Detalles de la publicación</h2>
              <p>Este material estará disponible inmediatamente para los estudiantes.</p>
            </div>

            <form id="form-material" data-redirect="catalogo.php" enctype="multipart/form-data" novalidate>
              <div class="form-grid">
                <div class="form-group full">
                  <label for="titulo">Título del material <span class="req">*</span></label>
                  <div class="input-wrapper">
                    <span class="input-icon">📝</span>
                    <input id="titulo" name="titulo" class="field with-icon" type="text" required maxlength="200" placeholder="Ej. Introducción al análisis de marcos rígidos">
                  </div>
                </div>

                <div class="form-group full">
                  <label for="tema_libre">Tema de Estructuras <span class="req">*</span></label>
                  <div class="input-wrapper">
                    <span class="input-icon">🏷️</span>
                    <input id="tema_libre" name="tema_libre" class="field with-icon" type="text" required maxlength="150" placeholder="Escribe el tema libremente">
                  </div>
                </div>

                <div class="form-group full">
                  <label for="descripcion">Descripción <span class="req">*</span></label>
                  <textarea id="descripcion" name="descripcion" class="field" required placeholder="Describe el objetivo y alcance de este material..."></textarea>
                </div>

                <div class="form-group full">
                  <label for="archivo">Archivo PDF <span class="req">*</span></label>
                  <div class="file-dropzone">
                    <div class="drop-icon">📄</div>
                    <strong>Selecciona el PDF docente</strong>
                    <span>Formato admitido: .PDF únicamente · Peso máximo: 10 MB</span>
                    <input type="file" id="archivo" name="archivo" accept="application/pdf,.pdf" required>
                  </div>
                </div>

                <div class="form-group full" style="margin-top: 8px; display: flex; flex-direction: row; gap: 12px;">
                  <button class="btn btn-primary" type="submit">Publicar ahora en catálogo →</button>
                  <a href="catalogo.php" class="btn btn-secondary">Cancelar</a>
                </div>
              </div>
            </form>
          </div>

          <aside class="guide-card">
            <h3>⚡ Publicación automática</h3>
            <ul class="guide-list">
              <li><span class="guide-bullet">✓</span><div>Al contar con rol docente, no requiere validación previa.</div></li>
              <li><span class="guide-bullet">✓</span><div>Quedará visible de inmediato para todos los alumnos registrados.</div></li>
            </ul>
            <div class="status-box direct">
              <strong>Estado inicial: Publicado</strong><br>
              El recurso se integrará automáticamente al catálogo de Estructuras.
            </div>
          </aside>
        </div>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
