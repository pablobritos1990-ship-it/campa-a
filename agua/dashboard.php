<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$db  = obtener_db();
$hoy = date('Y-m-d');

// Stock
$stock = obtener_stock($db);

// Ventas de hoy
$ventas_hoy = $db->prepare("SELECT COUNT(*) as cant, COALESCE(SUM(total),0) as total FROM ventas WHERE fecha = ? AND estado != 'cancelada'");
$ventas_hoy->execute([$hoy]);
$ventas_hoy = $ventas_hoy->fetch();

// Ventas pendientes de reparto
$pendientes_reparto = $db->query("SELECT COUNT(*) FROM ventas WHERE estado = 'confirmada'")->fetchColumn();

// Repartos de hoy
$repartos_hoy = $db->prepare("SELECT COUNT(*) FROM repartos WHERE fecha = ?");
$repartos_hoy->execute([$hoy]);
$repartos_hoy = $repartos_hoy->fetchColumn();

// Últimas ventas
$ultimas_ventas = $db->query("
    SELECT v.id, v.fecha, v.total, v.estado, c.nombre AS cliente
    FROM ventas v JOIN clientes c ON c.id = v.cliente_id
    ORDER BY v.creado_en DESC LIMIT 8
")->fetchAll();

// Producción del mes
$prod_mes = $db->prepare("
    SELECT p.nombre, p.litros, COALESCE(SUM(pr.cantidad), 0) AS total
    FROM productos p
    LEFT JOIN produccion pr ON pr.producto_id = p.id
        AND strftime('%Y-%m', pr.fecha) = strftime('%Y-%m', 'now')
    WHERE p.activo = 1
    GROUP BY p.id
");
$prod_mes->execute();
$prod_mes = $prod_mes->fetchAll();

$titulo_pagina = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php foreach ($stock as $s): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="icon" style="background:<?= $s['litros'] == 20 ? '#dbeafe' : '#cffafe' ?>">
                <i class="bi bi-droplet-half" style="color:<?= $s['litros'] == 20 ? '#2563eb' : '#0891b2' ?>"></i>
            </div>
            <div>
                <div class="value <?= $s['cantidad'] < 10 ? 'stock-bajo' : '' ?>"><?= $s['cantidad'] ?></div>
                <div class="label"><?= h($s['nombre']) ?> en stock</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="icon" style="background:#dcfce7">
                <i class="bi bi-cart-check" style="color:#16a34a"></i>
            </div>
            <div>
                <div class="value"><?= $ventas_hoy['cant'] ?></div>
                <div class="label">Ventas hoy · <?= formatear_moneda($ventas_hoy['total']) ?></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="icon" style="background:#fef9c3">
                <i class="bi bi-hourglass-split" style="color:#ca8a04"></i>
            </div>
            <div>
                <div class="value"><?= $pendientes_reparto ?></div>
                <div class="label">Pedidos pendientes de reparto</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="icon" style="background:#ede9fe">
                <i class="bi bi-truck" style="color:#7c3aed"></i>
            </div>
            <div>
                <div class="value"><?= $repartos_hoy ?></div>
                <div class="label">Repartos programados hoy</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Últimas ventas -->
    <div class="col-lg-8">
        <div class="table-card">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                <h6 class="mb-0 fw-semibold">Últimas ventas</h6>
                <?php if (es_vendedor()): ?>
                <a href="/agua/ventas/nueva.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus"></i> Nueva venta
                </a>
                <?php endif; ?>
            </div>
            <?php if (empty($ultimas_ventas)): ?>
                <div class="p-4 text-center text-muted">Sin ventas aún.</div>
            <?php else: ?>
            <table class="table table-hover">
                <thead><tr>
                    <th>#</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th>
                </tr></thead>
                <tbody>
                <?php foreach ($ultimas_ventas as $v): ?>
                <tr onclick="location.href='/agua/ventas/ver.php?id=<?= $v['id'] ?>'" style="cursor:pointer">
                    <td>#<?= $v['id'] ?></td>
                    <td><?= h($v['cliente']) ?></td>
                    <td><?= formatear_fecha($v['fecha']) ?></td>
                    <td><?= formatear_moneda($v['total']) ?></td>
                    <td><?= estado_badge($v['estado']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Producción del mes -->
    <div class="col-lg-4">
        <div class="table-card h-100">
            <div class="p-3 border-bottom">
                <h6 class="mb-0 fw-semibold">Producción este mes</h6>
            </div>
            <div class="p-3">
            <?php foreach ($prod_mes as $p): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <?= tipo_bidon_badge($p['litros']) ?>
                        <span class="ms-2 text-muted small"><?= h($p['nombre']) ?></span>
                    </div>
                    <strong><?= number_format($p['total']) ?> unid.</strong>
                </div>
            <?php endforeach; ?>
            <?php if (es_admin()): ?>
                <hr>
                <a href="/agua/produccion/nueva.php" class="btn btn-outline-primary btn-sm w-100">
                    <i class="bi bi-plus"></i> Registrar producción
                </a>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
