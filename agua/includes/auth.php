<?php
function sesion_activa(): bool {
    return !empty($_SESSION['agua_usuario_id']);
}

function requerir_login(): void {
    if (!sesion_activa()) {
        header('Location: /agua/index.php');
        exit;
    }
}

function requerir_rol(string ...$roles): void {
    requerir_login();
    if (!in_array($_SESSION['agua_rol'], $roles, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center">
            <h2>Acceso denegado</h2>
            <p>No tenés permiso para ver esta página.</p>
            <a href="/agua/dashboard.php">Volver al inicio</a></div>');
    }
}

function es_admin(): bool {
    return ($_SESSION['agua_rol'] ?? '') === 'admin';
}

function es_vendedor(): bool {
    return in_array($_SESSION['agua_rol'] ?? '', ['admin', 'vendedor'], true);
}

function es_repartidor(): bool {
    return ($_SESSION['agua_rol'] ?? '') === 'repartidor';
}

function usuario_id(): int {
    return (int)($_SESSION['agua_usuario_id'] ?? 0);
}

function usuario_nombre(): string {
    return $_SESSION['agua_nombre'] ?? '';
}

function usuario_rol(): string {
    return $_SESSION['agua_rol'] ?? '';
}
