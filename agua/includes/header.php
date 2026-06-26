<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/auth.php';
requerir_login();

$pagina_actual = $_SERVER['PHP_SELF'] ?? '';
function nav_activo(string $path): string {
    global $pagina_actual;
    return str_contains($pagina_actual, $path) ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $titulo_pagina ?? 'Gestión Agua' ?> — AguaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/agua/assets/style.css" rel="stylesheet">
    <?php if (!empty($css_extra)) echo $css_extra; ?>
</head>
<body>

<!-- SIDEBAR -->
<nav id="sidebar">
    <div class="brand">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-droplet-fill text-info fs-4"></i>
            <div>
                <h6>AguaGest</h6>
                <small>Gestión de bidones</small>
            </div>
        </div>
    </div>

    <div class="py-2">
        <a href="/agua/dashboard.php" class="nav-link<?= nav_activo('dashboard') ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <?php if (es_admin() || es_vendedor()): ?>
        <div class="nav-section">Comercial</div>
        <a href="/agua/clientes/listado.php" class="nav-link<?= nav_activo('/clientes/') ?>">
            <i class="bi bi-people"></i> Clientes
        </a>
        <a href="/agua/ventas/listado.php" class="nav-link<?= nav_activo('/ventas/') ?>">
            <i class="bi bi-cart3"></i> Ventas
        </a>
        <?php endif; ?>

        <?php if (es_admin()): ?>
        <div class="nav-section">Operaciones</div>
        <a href="/agua/produccion/stock.php" class="nav-link<?= nav_activo('/produccion/') ?>">
            <i class="bi bi-box-seam"></i> Producción y Stock
        </a>
        <a href="/agua/costos/resumen.php" class="nav-link<?= nav_activo('/costos/') ?>">
            <i class="bi bi-calculator"></i> Costos
        </a>
        <a href="/agua/productos/listado.php" class="nav-link<?= nav_activo('/productos/') ?>">
            <i class="bi bi-archive"></i> Productos
        </a>
        <?php endif; ?>

        <div class="nav-section">Distribución</div>
        <a href="/agua/repartos/listado.php" class="nav-link<?= nav_activo('/repartos/') ?>">
            <i class="bi bi-truck"></i> Repartos
        </a>

        <?php if (es_admin()): ?>
        <div class="nav-section">Sistema</div>
        <a href="/agua/usuarios/listado.php" class="nav-link<?= nav_activo('/usuarios/') ?>">
            <i class="bi bi-person-gear"></i> Usuarios
        </a>
        <?php endif; ?>
    </div>

    <div class="user-panel">
        <small><?= rol_badge(usuario_rol()) ?></small><br>
        <span><?= h(usuario_nombre()) ?></span><br>
        <a href="/agua/logout.php" class="btn btn-sm btn-outline-light mt-2 w-100">
            <i class="bi bi-box-arrow-right"></i> Salir
        </a>
    </div>
</nav>

<!-- MAIN -->
<div id="main">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="document.getElementById('sidebar').classList.toggle('open')">
            <i class="bi bi-list"></i>
        </button>
        <h1><?= $titulo_pagina ?? 'AguaGest' ?></h1>
    </div>
    <div class="content-area">
