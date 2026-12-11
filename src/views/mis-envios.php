<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirRolesVista(['semestres_superiores'], false, 'catalogo.php');
$pdo = getDbConnection();
$aportaciones = listarAportacionesPorAutor($pdo, (int)$usuario['id_usuario']);

$tituloPagina = 'Mis envíos';
$paginaActiva = 'mis-envios';
$migaPan = 'Portal académico / <strong>Mis envíos</strong>';

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div class="eyebrow">Seguimiento</div>
        <div class="heading">
          <div>
            <h1>Estado de mis envíos</h1>
            <p class="sub">Consulta si tus aportaciones siguen en revisión o ya fueron publicadas.</p>
          </div>
          <a href="aportar.php" class="btn btn-primary">＋ Nuevo envío</a>
        </div>

        <div class="panel">
          <div class="panelhead">
            <h2>Historial vigente (<?= count($aportaciones) ?>)</h2>
            <span class="field-hint">Los archivos pendientes no pueden descargarse desde aquí.</span>
          </div>

          <?php if (empty($aportaciones)): ?>
            <div class="preview" style="min-height: 160px;">
              <strong>Aún no tienes aportaciones registradas</strong>
              <span class="field-hint">Cuando envíes un material, podrás consultar aquí su estado.</span>
            </div>
          <?php else: ?>
            <?php foreach ($aportaciones as $item): ?>
              <div class="row">
                <div class="fileicon">PDF</div>
                <div class="rowmain">
                  <strong><?= e($item['titulo']) ?></strong>
                  <small>
                    Tema: <?= e($item['tema_libre']) ?> ·
                    <?php if ($item['estado'] === 'publicado' && !empty($item['fecha_publicacion'])): ?>
                      Publicado: <?= e(date('d/m/Y', strtotime($item['fecha_publicacion']))) ?>
                    <?php else: ?>
                      Enviado: <?= e(date('d/m/Y', strtotime($item['fecha_envio']))) ?>
                    <?php endif; ?>
                  </small>
                </div>
                <?php if ($item['estado'] === 'publicado'): ?>
                  <a href="detalle.php?id=<?= (int)$item['id_material'] ?>" class="tag green">Publicado en catálogo</a>
                <?php else: ?>
                  <span class="tag gold">Pendiente de revisión</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
