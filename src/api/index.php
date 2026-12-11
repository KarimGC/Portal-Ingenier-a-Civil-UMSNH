<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

if (usuarioActual()) {
    header('Location: views/catalogo.php');
    exit;
}

header('Location: views/login.php');
exit;
