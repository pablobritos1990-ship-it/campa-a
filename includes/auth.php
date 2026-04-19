<?php
// Control de sesión y permisos por rol

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirige al login si no hay sesión activa
function verificar_sesion(): void {
    if (empty($_SESSION['usuario_id'])) {
        header('Location: /index.php');
        exit;
    }
}

// Verifica que el usuario tenga uno de los roles permitidos
function verificar_rol(array $roles): void {
    verificar_sesion();
    if (!in_array($_SESSION['rol'] ?? '', $roles)) {
        header('Location: /dashboard.php');
        exit;
    }
}

function es_admin(): bool {
    return ($_SESSION['rol'] ?? '') === 'admin';
}

function es_referente(): bool {
    return ($_SESSION['rol'] ?? '') === 'referente';
}

function es_militante(): bool {
    return ($_SESSION['rol'] ?? '') === 'militante';
}

// ID del usuario logueado
function usuario_id(): int {
    return (int)($_SESSION['usuario_id'] ?? 0);
}

// Circuito asignado al usuario (para referentes)
function circuito_id(): ?int {
    return !empty($_SESSION['circuito_id']) ? (int)$_SESSION['circuito_id'] : null;
}
