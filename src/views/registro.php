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
  <title>Crear cuenta — Aula Estructuras</title>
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
        <span class="tag" style="background: rgba(255,255,255,0.15); color: #fff; border-color: rgba(255,255,255,0.3);">Registro de estudiantes</span>
        <h1>Únete a la comunidad académica de Estructuras.</h1>
        <p>Crea tu cuenta para explorar apuntes validados o compartir tus propios ejercicios con nuevas generaciones.</p>
      </div>

      <small style="color: #93c5fd;">Acceso exclusivo mediante registro autorizado</small>
    </section>

    <section class="auth-form-side">
      <div class="auth-box">
        <div class="eyebrow">Nueva cuenta</div>
        <h2 style="font-size: 24px; margin: 4px 0 6px; color: var(--navy-950);">Crear cuenta</h2>
        <p class="sub" style="margin-bottom: 20px;">Completa tus datos para solicitar tu acceso.</p>

        <div id="auth-alert" class="status-box pending" style="display:none; margin-bottom: 16px;" role="alert"></div>

        <form id="form-registro" novalidate>
          <div class="form-grid">
            <div class="form-group full">
              <label for="nombre">Nombre completo</label>
              <div class="input-wrapper">
                <span class="input-icon">🪪</span>
                <input class="field with-icon" id="nombre" name="nombre" type="text" maxlength="120" required placeholder="Nombre y apellidos">
              </div>
            </div>

            <div class="form-group full">
              <label for="identificador_acceso">Identificador de acceso</label>
              <div class="input-wrapper">
                <span class="input-icon">👤</span>
                <input class="field with-icon" id="identificador_acceso" name="identificador_acceso" type="text" maxlength="100" required placeholder="Crea tu identificador único">
              </div>
            </div>

            <div class="form-group full">
              <label for="password">Contraseña</label>
              <div class="input-wrapper">
                <span class="input-icon">🔒</span>
                <input class="field with-icon with-toggle" id="password" name="password" type="password" minlength="8" required placeholder="Mínimo 8 caracteres">
                <button type="button" class="toggle-password" data-toggle-password="password" aria-label="Ver contraseña" aria-pressed="false">Ver</button>
              </div>
            </div>

            <div class="form-group full">
              <div class="status-box pending" style="margin-top: 0;">
                Los privilegios docentes y de administración se asignan internamente por procedimiento autorizado.
              </div>
              <button class="btn btn-primary" type="submit" style="width: 100%; padding: 13px; margin-top: 12px;">Registrarme →</button>
            </div>
          </div>
        </form>

        <div style="margin-top: 18px; text-align: center;">
          <a href="login.php" class="btn btn-quiet">← Volver al inicio de sesión</a>
        </div>
      </div>
    </section>
  </div>
  <script src="../js/app.js"></script>
</body>
</html>
