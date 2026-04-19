<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= limpiar($titulo_pagina ?? 'Campaña') ?> — Gestión Territorial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/style.css" rel="stylesheet">
    <?php if (!empty($incluir_leaflet)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/dashboard.php">
            <i class="bi bi-geo-alt-fill"></i> Campaña
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="/contactos/listado.php">
                        <i class="bi bi-people"></i> Contactos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/circuitos/listado.php">
                        <i class="bi bi-map"></i> Circuitos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/actividades/listado.php">
                        <i class="bi bi-calendar-event"></i> Actividades
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/tareas/listado.php">
                        <i class="bi bi-check2-square"></i> Tareas
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-bar-chart"></i> Informes
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/informes/mapa.php"><i class="bi bi-pin-map"></i> Mapa</a></li>
                        <li><a class="dropdown-item" href="/informes/estadisticas.php"><i class="bi bi-graph-up"></i> Estadísticas</a></li>
                        <li><a class="dropdown-item" href="/informes/exportar.php"><i class="bi bi-download"></i> Exportar CSV</a></li>
                    </ul>
                </li>
                <?php if (es_admin()): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/usuarios/listado.php">
                        <i class="bi bi-person-gear"></i> Usuarios
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <?= limpiar($_SESSION['nombre'] ?? 'Usuario') ?>
                        <span class="badge bg-warning text-dark ms-1">
                            <?= limpiar($_SESSION['rol'] ?? '') ?>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item text-danger" href="/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid py-3 px-3 px-lg-4">
