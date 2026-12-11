<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

$usuario = exigirRolesVista(['semestres_superiores'], false, 'catalogo.php');

$tituloPagina = 'Aportar material';
$paginaActiva = 'aportar';
$migaPan = 'Portal académico / <strong>Aportar material</strong>';

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div class="eyebrow">Aportación estudiantil</div>
        <div class="heading">
          <div>
            <h1>Subir nuevo material</h1>
            <p class="sub">Comparte apuntes o ejercicios para apoyar a compañeros de primer ingreso.</p>
          </div>
        </div>

        <div id="feedback-box" class="status-box pending" style="display:none; margin-bottom:16px;" role="alert"></div>

        <div class="form-layout">
          <div class="form-card">
            <div class="form-card-header">
              <h2>Datos del recurso académico</h2>
              <p>Todos los campos marcados con <span class="req">*</span> son obligatorios.</p>
            </div>

            <form id="form-material" data-redirect="mis-envios.php" enctype="multipart/form-data" novalidate>
              <div class="form-grid">
                <div class="form-group full">
                  <label for="titulo">Título del material <span class="req">*</span></label>
                  <div class="input-wrapper">
                    <span class="input-icon">📝</span>
                    <input id="titulo" name="titulo" class="field with-icon" type="text" required maxlength="200" placeholder="Ej. Formulario y ejercicios de vigas isostáticas">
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
                  <label for="descripcion">Descripción del contenido <span class="req">*</span></label>
                  <textarea id="descripcion" name="descripcion" class="field" required placeholder="Explica brevemente qué temas cubre el documento..."></textarea>
                </div>

                <div class="form-group full">
                  <label for="archivo">Documento PDF <span class="req">*</span></label>
                  <div class="file-dropzone">
                    <div class="drop-icon">📄</div>
                    <strong>Selecciona tu archivo PDF desde tu equipo</strong>
                    <span>Formato admitido: .PDF únicamente · Peso máximo: 10 MB</span>
                    <input type="file" id="archivo" name="archivo" accept="application/pdf,.pdf" required>
                  </div>
                </div>

                <div class="form-group full" style="margin-top: 8px; display: flex; flex-direction: row; gap: 12px;">
                  <button class="btn btn-primary" type="submit">Enviar a revisión →</button>
                  <a href="catalogo.php" class="btn btn-secondary">Cancelar</a>
                </div>
              </div>
            </form>
          </div>

          <aside class="guide-card">
            <h3>📌 Antes de enviar</h3>
            <ul class="guide-list">
              <li><span class="guide-bullet">1</span><div>Verifica que el archivo sea legible y esté en formato <strong>PDF</strong>.</div></li>
              <li><span class="guide-bullet">2</span><div>Asegúrate de que el contenido pertenezca al área de <strong>Estructuras</strong>.</div></li>
              <li><span class="guide-bullet">3</span><div>El tamaño máximo permitido por archivo es de <strong>10 MB</strong>.</div></li>
            </ul>
            <div class="status-box pending">
              <strong>Estado inicial: Pendiente</strong><br>
              Tu envío no aparecerá en el catálogo hasta que el profesor administrador lo revise y apruebe.
            </div>
          </aside>
        </div>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
