<?php

declare(strict_types=1);

/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $paginaActiva */
/** @var string $migaPan */
/** @var int $totalPendientes */

$tituloPagina = $tituloPagina ?? 'Aula Estructuras';
$paginaActiva = $paginaActiva ?? '';
$migaPan = $migaPan ?? 'Portal académico / <strong>Catálogo</strong>';
$totalPendientes = $totalPendientes ?? 0;

$rol = $usuario['rol'];
$esAdmin = !empty($usuario['es_admin_docente']);
$csrfToken = obtenerCsrfToken();

$navLabel = match (true) {
    $esAdmin => 'Administración académica',
    $rol === 'profesor' => 'Espacio docente',
    $rol === 'semestres_superiores' => 'Espacio de colaborador',
    default => 'Menú de estudiante',
};
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title><?= e($tituloPagina) ?> — Aula Estructuras</title>
  <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="mark">E</div>
        <div><b>Aula Estructuras</b><small>Portal académico</small></div>
      </div>
      <div class="navlabel"><?= e($navLabel) ?></div>
      <nav class="nav" aria-label="Navegación principal">
        <a href="catalogo.php" class="<?= $paginaActiva === 'catalogo' ? 'active' : '' ?>"><span class="ico">⌕</span>Catálogo</a>

        <?php if ($rol === 'semestres_superiores'): ?>
          <a href="aportar.php" class="<?= $paginaActiva === 'aportar' ? 'active' : '' ?>"><span class="ico">＋</span>Aportar material</a>
          <a href="mis-envios.php" class="<?= $paginaActiva === 'mis-envios' ? 'active' : '' ?>"><span class="ico">▤</span>Mis envíos</a>
        <?php endif; ?>

        <?php if ($rol === 'profesor'): ?>
          <a href="publicar-docente.php" class="<?= $paginaActiva === 'publicar' ? 'active' : '' ?>"><span class="ico">↗</span>Publicar material</a>
        <?php endif; ?>

        <?php if ($esAdmin): ?>
          <a href="revision.php" class="<?= $paginaActiva === 'revision' ? 'active' : '' ?>"><span class="ico">✓</span>Revisión de solicitudes<?= $totalPendientes > 0 ? ' (' . (int)$totalPendientes . ')' : '' ?></a>
        <?php endif; ?>
      </nav>
      <div class="sidefoot"><strong>Facultad de Ingeniería Civil</strong>UMSNH · Área de Estructuras</div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div class="crumb"><?= $migaPan ?></div>
        <div class="topright">
          <span class="role-badge"><?= e(etiquetaRol($usuario)) ?></span>
          <button type="button" id="btn-logout" class="btn btn-quiet">Cerrar sesión</button>
          <div class="avatar" title="<?= e($usuario['nombre']) ?>"><?= e(inicialesUsuario($usuario['nombre'])) ?></div>
        </div>
      </header>
