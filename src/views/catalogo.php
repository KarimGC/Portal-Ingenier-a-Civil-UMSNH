<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../repositories/material_repo.php';

$usuario = exigirSesionVista('login.php');
$pdo = getDbConnection();

$tituloBusqueda = trim((string)($_GET['titulo'] ?? ''));
$pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;

$datosCatalogo = listarMaterialesPublicados($pdo, $tituloBusqueda, $pagina, APP_PAGE_SIZE);
$items = $datosCatalogo['items'];
$totalPaginas = $datosCatalogo['total_paginas'];

$esAdmin = !empty($usuario['es_admin_docente']);
$rol = $usuario['rol'];
$totalPendientes = $esAdmin ? contarPendientes($pdo) : 0;

$tituloPagina = 'Catálogo';
$paginaActiva = 'catalogo';
$migaPan = ($esAdmin ? 'Administración' : 'Portal académico') . ' / <strong>Catálogo</strong>';

require_once __DIR__ . '/../includes/header.php';
?>
      <div class="content">
        <div class="eyebrow"><?= $esAdmin ? 'Gestión completa' : ($rol === 'profesor' ? 'Repositorio docente' : 'Repositorio de apoyo') ?></div>
        <div class="heading">
          <div>
            <h1><?= $rol === 'profesor' ? 'Catálogo de Estructuras' : 'Material para aprender Estructuras' ?></h1>
            <p class="sub">
              <?php if ($esAdmin): ?>
                Administra el repositorio publicado, sube material o revisa solicitudes pendientes.
              <?php elseif ($rol === 'profesor'): ?>
                Consulta recursos publicados, publica nuevo material o retira publicaciones del repositorio.
              <?php elseif ($rol === 'semestres_superiores'): ?>
                Consulta recursos publicados o aporta nuevo material para revisión académica.
              <?php else: ?>
                Consulta y descarga guías, ejercicios resueltos y apuntes validados para tus clases.
              <?php endif; ?>
            </p>
          </div>

          <?php if ($esAdmin): ?>
            <a href="revision.php" class="btn btn-primary">✓ Ver <?= (int)$totalPendientes ?> solicitudes pendientes</a>
          <?php elseif ($rol === 'profesor'): ?>
            <a href="publicar-docente.php" class="btn btn-primary">↗ Publicar material</a>
          <?php elseif ($rol === 'semestres_superiores'): ?>
            <a href="aportar.php" class="btn btn-primary">＋ Aportar material</a>
          <?php endif; ?>
        </div>

        <?php if ($rol === 'primer_ingreso'): ?>
          <div class="welcome">
            <div>
              <h2>Un buen paso empieza por entender las bases.</h2>
              <p>Busca por título y abre cualquier ficha para visualizar o descargar el archivo PDF en tu dispositivo.</p>
            </div>
          </div>
        <?php endif; ?>

        <div id="feedback-box" class="status-box pending" style="display:none; margin-bottom:16px;" role="alert"></div>

        <div class="panel">
          <div class="panelhead">
            <h2>Recursos disponibles (<?= (int)$datosCatalogo['total'] ?>)</h2>
            <form action="catalogo.php" method="GET" class="filters">
              <label for="busqueda-titulo" class="sr-only" style="position:absolute;left:-9999px;">Buscar por título</label>
              <input id="busqueda-titulo" name="titulo" value="<?= e($tituloBusqueda) ?>" class="field" style="width: 280px;" type="search" placeholder="⌕ Buscar por título...">
              <button type="submit" class="btn btn-primary">Buscar</button>
              <?php if ($tituloBusqueda !== ''): ?>
                <a href="catalogo.php" class="btn btn-secondary">Limpiar</a>
              <?php endif; ?>
            </form>
          </div>

          <?php if (empty($items)): ?>
            <div class="preview" style="min-height: 180px; text-align:center; padding: 24px;">
              <strong>No se encontraron materiales publicados</strong>
              <span class="field-hint">
                <?= $tituloBusqueda !== '' ? 'No hay coincidencias para "' . e($tituloBusqueda) . '". Intenta con otro término.' : 'Aún no hay recursos publicados en el repositorio.' ?>
              </span>
            </div>
          <?php else: ?>
            <div class="materials">
              <?php foreach ($items as $item): ?>
                <?php $fechaMostrar = $item['fecha_publicacion'] ?: $item['fecha_envio']; ?>
                <article class="material">
                  <div class="cover"><span class="pdf">PDF ↗</span></div>
                  <div class="materialbody">
                    <span class="tag"><?= e($item['tema_libre']) ?></span>
                    <h3><?= e($item['titulo']) ?></h3>
                    <p><?= e(mb_strimwidth($item['descripcion'], 0, 140, '...')) ?></p>
                    <div class="meta">
                      <span><?= e($item['autor_nombre']) ?></span>
                      <span><?= e(date('d/m/Y', strtotime($fechaMostrar))) ?></span>
                    </div>
                    <div class="card-actions">
                      <a href="detalle.php?id=<?= (int)$item['id_material'] ?>" class="btn btn-secondary" style="flex: 1;">
                        <?= $rol === 'profesor' ? 'Ver recurso' : 'Ver y descargar PDF →' ?>
                      </a>
                      <?php if ($rol === 'profesor'): ?>
                        <a href="detalle.php?id=<?= (int)$item['id_material'] ?>#eliminar" class="btn btn-danger" style="padding: 11px 12px;">Eliminar</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>

            <?php if ($totalPaginas > 1): ?>
              <div style="display:flex; justify-content:center; gap:8px; margin-top:24px; flex-wrap:wrap;">
                <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                  <a href="catalogo.php?titulo=<?= urlencode($tituloBusqueda) ?>&pagina=<?= $p ?>"
                     class="btn <?= $p === $pagina ? 'btn-primary' : 'btn-secondary' ?>">
                    <?= $p ?>
                  </a>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
