const MAX_PDF_BYTES = 10485760;

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

function mostrarAlerta(elId, mensaje, esExito = false) {
  const box = document.getElementById(elId);
  if (!box) return;
  box.textContent = mensaje;
  box.className = 'status-box ' + (esExito ? 'direct' : 'pending');
  box.style.display = 'block';
  box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function generarClaveOperacion() {
  if (window.crypto && crypto.randomUUID) {
    return crypto.randomUUID();
  }
  return 'op_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
}

// 0. Mostrar / ocultar contraseña en login y registro
document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const targetId = btn.getAttribute('data-toggle-password');
    const input = targetId ? document.getElementById(targetId) : null;
    if (!input) return;
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    btn.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
    btn.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Ver contraseña');
    btn.textContent = mostrar ? 'Ocultar' : 'Ver';
  });
});

// 1. Login
const formLogin = document.getElementById('form-login');
if (formLogin) {
  formLogin.addEventListener('submit', async (e) => {
    e.preventDefault();
    const identificador_acceso = formLogin.identificador_acceso.value.trim();
    const password = formLogin.password.value;

    if (!identificador_acceso || !password) {
      mostrarAlerta('auth-alert', 'Ingresa tu identificador de acceso y contraseña.');
      return;
    }

    try {
      const res = await fetch('../api/sesion.php?accion=login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ identificador_acceso, password }),
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        mostrarAlerta('auth-alert', data.error?.mensaje || 'No se pudo iniciar sesión.');
        return;
      }
      window.location.href = 'catalogo.php';
    } catch (err) {
      mostrarAlerta('auth-alert', 'Error de conexión con el servidor.');
    }
  });
}

// 2. Registro
const formRegistro = document.getElementById('form-registro');
if (formRegistro) {
  formRegistro.addEventListener('submit', async (e) => {
    e.preventDefault();
    const nombre = formRegistro.nombre.value.trim();
    const identificador_acceso = formRegistro.identificador_acceso.value.trim();
    const password = formRegistro.password.value;

    if (!nombre || !identificador_acceso || password.length < 8) {
      mostrarAlerta('auth-alert', 'Completa todos los campos. La contraseña debe tener al menos 8 caracteres.');
      return;
    }

    try {
      const res = await fetch('../api/sesion.php?accion=registro', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nombre, identificador_acceso, password }),
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        mostrarAlerta('auth-alert', data.error?.mensaje || 'No se pudo completar el registro.');
        return;
      }
      mostrarAlerta('auth-alert', 'Cuenta creada correctamente. Redirigiendo al inicio de sesión...', true);
      setTimeout(() => { window.location.href = 'login.php'; }, 1200);
    } catch (err) {
      mostrarAlerta('auth-alert', 'Error de conexión con el servidor.');
    }
  });
}

// 3. Logout
const btnLogout = document.getElementById('btn-logout');
if (btnLogout) {
  btnLogout.addEventListener('click', async () => {
    try {
      await fetch('../api/sesion.php?accion=logout', {
        method: 'POST',
        headers: { 'X-CSRF-Token': getCsrfToken() },
      });
    } finally {
      window.location.href = 'login.php';
    }
  });
}

// 4. Envío estudiantil / Publicación docente con clave de operación idempotente
const formMaterial = document.getElementById('form-material');
if (formMaterial) {
  let claveOperacionActual = generarClaveOperacion();

  formMaterial.addEventListener('input', (e) => {
    if (e.target.name !== 'archivo') {
      claveOperacionActual = generarClaveOperacion();
    }
  });

  const archivoInputField = formMaterial.querySelector('input[type="file"][name="archivo"]');
  if (archivoInputField) {
    archivoInputField.addEventListener('change', () => {
      const dropzoneStrong = archivoInputField.closest('.file-dropzone')?.querySelector('strong');
      const file = archivoInputField.files?.[0];
      if (dropzoneStrong && file) {
        dropzoneStrong.textContent = 'Archivo seleccionado: ' + file.name;
      }
    });
  }

  formMaterial.addEventListener('submit', async (e) => {
    e.preventDefault();
    const titulo = formMaterial.titulo.value.trim();
    const tema = formMaterial.tema_libre.value.trim();
    const desc = formMaterial.descripcion.value.trim();
    const archivoInput = formMaterial.archivo;
    const archivo = archivoInput.files[0];

    if (!titulo || !tema || !desc) {
      mostrarAlerta('feedback-box', 'Título, tema de Estructuras y descripción son obligatorios.');
      return;
    }
    if (!archivo) {
      mostrarAlerta('feedback-box', 'Debes seleccionar un documento PDF.');
      return;
    }
    if (archivo.type && !['application/pdf', 'application/x-pdf'].includes(archivo.type) && !archivo.name.toLowerCase().endsWith('.pdf')) {
      mostrarAlerta('feedback-box', 'Solo se admiten archivos en formato PDF.');
      return;
    }
    if (archivo.size > MAX_PDF_BYTES) {
      mostrarAlerta('feedback-box', 'El archivo supera el límite máximo permitido de 10 MB.');
      return;
    }

    const fd = new FormData(formMaterial);
    fd.append('clave_operacion', claveOperacionActual);

    const btnSubmit = formMaterial.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const res = await fetch('../api/materiales.php', {
        method: 'POST',
        headers: { 'X-CSRF-Token': getCsrfToken() },
        body: fd,
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        if (res.status === 409) {
          claveOperacionActual = generarClaveOperacion();
        }
        mostrarAlerta('feedback-box', data.error?.mensaje || 'No se pudo procesar el envío.');
        if (btnSubmit) btnSubmit.disabled = false;
        return;
      }

      const destino = formMaterial.dataset.redirect || 'catalogo.php';
      mostrarAlerta('feedback-box', 'Material registrado correctamente. Redirigiendo...', true);
      setTimeout(() => { window.location.href = destino; }, 900);
    } catch (err) {
      mostrarAlerta('feedback-box', 'No se pudo confirmar el envío por fallo de red. Puedes reintentar sin duplicar el registro.');
      if (btnSubmit) btnSubmit.disabled = false;
    }
  });
}

// 5. Eliminar publicación desde detalle.php
const btnEliminarMat = document.getElementById('btn-eliminar-material');
if (btnEliminarMat) {
  btnEliminarMat.addEventListener('click', async () => {
    const confirmado = window.confirm('¿Confirmas eliminar definitivamente este material y su archivo PDF? Esta acción no se puede deshacer.');
    if (!confirmado) return;

    const idMaterial = Number(btnEliminarMat.dataset.id);
    const version = Number(btnEliminarMat.dataset.version);

    try {
      const res = await fetch('../api/materiales.php', {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': getCsrfToken(),
        },
        body: JSON.stringify({ id_material: idMaterial, version }),
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        mostrarAlerta('feedback-box', data.error?.mensaje || 'No se pudo eliminar el material.');
        return;
      }
      window.location.href = 'catalogo.php';
    } catch (err) {
      mostrarAlerta('feedback-box', 'Error de red al intentar eliminar el material.');
    }
  });
}

// 6. Moderación en revision.php
const formModeracion = document.getElementById('form-moderacion');
if (formModeracion) {
  formModeracion.querySelectorAll('[data-mod-accion]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const accion = btn.dataset.modAccion;
      if (accion === 'eliminar') {
        const ok = window.confirm('¿Confirmas eliminar definitivamente esta solicitud pendiente y su PDF? Esta acción no se puede deshacer.');
        if (!ok) return;
      }

      const payload = {
        accion,
        id_material: Number(formModeracion.id_material.value),
        version: Number(formModeracion.version.value),
        titulo: formModeracion.titulo.value.trim(),
        tema_libre: formModeracion.tema_libre.value.trim(),
        descripcion: formModeracion.descripcion.value.trim(),
      };

      try {
        const res = await fetch('../api/moderacion.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          mostrarAlerta('feedback-box', data.error?.mensaje || 'No se pudo completar la acción.');
          return;
        }
        if (accion === 'guardar') {
          if (data.version) {
            formModeracion.version.value = String(data.version);
          }
          mostrarAlerta('feedback-box', 'Cambios guardados correctamente.', true);
          return;
        }
        window.location.href = 'revision.php';
      } catch (err) {
        mostrarAlerta('feedback-box', 'Error de conexión al procesar la revisión.');
      }
    });
  });
}
