<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

if (usuarioActual()) {
    header('Location: catalogo.php');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión — Aula Estructuras</title>
  <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
  <div class="auth-split">
    <section class="auth-banner">
      <div style="display: flex; align-items: center; gap: 12px;">
        <div class="mark">E</div>
        <div>
          <strong style="font-size: 16px; display: block;">Aula Estructuras</strong>
          <small style="color: #bfdbfe;">Facultad de Ingeniería Civil · UMSNH</small>
        </div>
      </div>

      <div class="auth-banner-content">
        <span class="tag" style="background: rgba(255,255,255,0.15); color: #fff; border-color: rgba(255,255,255,0.3);">Repositorio Académico</span>
        <h1>Todo el material de Estructuras en un solo lugar.</h1>
        <p>Consulta guías resueltas, apuntes validados por docentes y recursos de apoyo diseñados para estudiantes de primer ingreso.</p>
      </div>

      <small style="color: #93c5fd;">Universidad Michoacana de San Nicolás de Hidalgo</small>
    </section>

    <section class="auth-form-side">
      <div class="auth-box">
        <div class="auth-header">
          <div class="mark">E</div>
          <div>
            <strong style="font-size: 16px; display: block;">Aula Estructuras</strong>
            <small style="color: var(--muted);">Facultad de Ingeniería Civil · UMSNH</small>
          </div>
        </div>

        <div class="eyebrow">Acceso al portal</div>
        <h2 style="font-size: 24px; margin: 4px 0 6px; color: var(--navy-950);">Iniciar sesión</h2>
        <p class="sub" style="margin-bottom: 22px;">Ingresa con tu identificador para continuar.</p>

        <div id="auth-alert" class="status-box pending" style="display:none; margin-bottom: 16px;" role="alert"></div>

        <form id="form-login" novalidate>
          <div class="form-grid">
            <div class="form-group full">
              <label for="identificador_acceso">Identificador de acceso</label>
              <div class="input-wrapper">
                <span class="input-icon">👤</span>
                <input class="field with-icon" id="identificador_acceso" name="identificador_acceso" type="text" required autocomplete="username" placeholder="Ej. 1928374x">
              </div>
            </div>

            <div class="form-group full">
              <label for="password">Contraseña</label>
              <div class="input-wrapper">
                <span class="input-icon">🔒</span>
                <input class="field with-icon with-toggle" id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••">
                <button type="button" class="toggle-password" data-toggle-password="password" aria-label="Ver contraseña" aria-pressed="false">Ver</button>
              </div>
            </div>

            <div class="form-group full" style="margin-top: 6px;">
              <button class="btn btn-primary" type="submit" style="width: 100%; padding: 13px;">Entrar al portal →</button>
            </div>
          </div>
        </form>

        <div style="margin-top: 22px; padding-top: 16px; border-top: 1.5px solid var(--blue-100); text-align: center;">
          <span class="field-hint">¿Aún no tienes cuenta? <a href="registro.php" style="color: var(--blue-600); font-weight: 700;">Crear cuenta</a></span>
        </div>
      </div>
    </section>
  </div>
  <script src="../js/app.js"></script>
</body>
</html>
