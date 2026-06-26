<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();

$costos = $db->query("SELECT c.*, p.nombre AS producto_nombre, p.litros FROM costos c LEFT JOIN productos p ON p.id=c.producto_id WHERE c.activo=1 ORDER BY c.tipo, c.categoria")->fetchAll();
$productos = $db->query("SELECT * FROM productos WHERE activo=1 ORDER BY litros")->fetchAll();

// Calcular costo por bidon
$costo_por_bidon = [];
$costos_fijos_total = 0;
foreach ($costos as $c) {
    if ($c['tipo'] === 'fijo') {
        $costos_fijos_total += $c['monto'];
    } elseif ($c['tipo'] === 'variable' && $c['producto_id']) {
        $costo_por_bidon[$c['producto_id']] = ($costo_por_bidon[$c['producto_id']] ?? 0) + $c['monto'];
    }
}

$titulo_pagina = 'Costos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <a href="/agua/costos/nuevo.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuevo costo
    </a>
</div>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Costo guardado. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Resumen por producto -->
<div class="row g-3 mb-4">
    <?php foreach ($productos as $p): ?>
    <?php
        $costo_var = $costo_por_bidon[$p['id']] ?? 0;
        $margen = $p['precio_venta'] - $costo_var;
        $pct    = $p['precio_venta'] > 0 ? ($margen / $p['precio_venta']) * 100 : 0;
    ?>
    <div class="col-md-6">
        <div class="form-card">
            <div class="d-flex align-items-center gap-2 mb-3">
                <?= tipo_bidon_badge($p['litros']) ?>
                <h6 class="mb-0 fw-semibold"><?= h($p['nombre']) ?></h6>
            </div>
            <div class="row g-2 text-center">
                <div class="col-4">
                    <div class="text-muted small">Costo variable</div>
                    <div class="fw-bold text-danger"><?= formatear_moneda($costo_var) ?></div>
                </div>
                <div class="col-4">
                    <div class="text-muted small">Precio venta</div>
                    <div class="fw-bold"><?= formatear_moneda($p['precio_venta']) ?></div>
                </div>
                <div class="col-4">
                    <div class="text-muted small">Margen</div>
                    <div class="fw-bold text-success"><?= formatear_moneda($margen) ?> <small class="text-muted">(<?= number_format($pct,1) ?>%)</small></div>
                </div>
            </div>
            <div class="progress mt-3" style="height:6px">
                <div class="progress-bar bg-success" style="width:<?= max(0,min(100,$pct)) ?>%"></div>
            </div>
            <div class="text-muted small mt-1">Margen sobre precio de venta</div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="col-md-12">
        <div class="stat-card">
            <div class="icon" style="background:#fef3c7">
                <i class="bi bi-building" style="color:#d97706"></i>
            </div>
            <div>
                <div class="value"><?= formatear_moneda($costos_fijos_total) ?></div>
                <div class="label">Total costos fijos mensuales</div>
            </div>
        </div>
    </div>
</div>

<!-- Listado de costos -->
<div class="table-card">
    <div class="p-3 border-bottom"><h6 class="mb-0 fw-semibold">Detalle de costos</h6></div>
    <table class="table table-hover">
        <thead><tr>
            <th>Nombre</th><th>Tipo</th><th>Categoría</th><th>Producto</th><th>Monto</th><th>Unidad</th><th></th>
        </tr></thead>
        <tbody>
        <?php if (empty($costos)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Sin costos cargados.</td></tr>
        <?php else: ?>
            <?php foreach ($costos as $c): ?>
            <tr>
                <td><?= h($c['nombre']) ?></td>
                <td><span class="badge <?= $c['tipo']==='fijo' ? 'bg-secondary' : 'bg-primary' ?>"><?= ucfirst($c['tipo']) ?></span></td>
                <td><?= ucfirst(str_replace('_',' ',$c['categoria'])) ?></td>
                <td><?= $c['producto_nombre'] ? tipo_bidon_badge($c['litros']).' '.h($c['producto_nombre']) : '<span class="text-muted">General</span>' ?></td>
                <td><?= formatear_moneda($c['monto']) ?></td>
                <td><?= h($c['unidad'] ?? '-') ?></td>
                <td>
                    <a href="/agua/costos/editar.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
