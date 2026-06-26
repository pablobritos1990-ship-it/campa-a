<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$stock = obtener_stock($db);

// Historial de producción últimos 30 días
$historial = $db->query("
    SELECT pr.id, pr.fecha, pr.cantidad, pr.observaciones, p.nombre AS producto, p.litros, u.nombre AS usuario
    FROM produccion pr
    JOIN productos p ON p.id=pr.producto_id
    LEFT JOIN usuarios u ON u.id=pr.usuario_id
    WHERE pr.fecha >= date('now','-30 days')
    ORDER BY pr.creado_en DESC
")->fetchAll();

// Ajuste manual de stock (admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'ajuste') {
    $producto_id = (int)$_POST['producto_id'];
    $nueva_cant  = (int)$_POST['cantidad'];
    if ($producto_id > 0 && $nueva_cant >= 0) {
        $db->exec("INSERT OR IGNORE INTO stock (producto_id, cantidad) VALUES ({$producto_id}, 0)");
        $db->prepare("UPDATE stock SET cantidad=?, ultima_actualizacion=CURRENT_TIMESTAMP WHERE producto_id=?")
           ->execute([$nueva_cant, $producto_id]);
        header('Location: /agua/produccion/stock.php?ok=ajuste'); exit;
    }
}

$titulo_pagina = 'Producción y Stock';
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?= $_GET['ok']==='ajuste' ? 'Stock ajustado.' : 'Producción registrada.' ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stock actual -->
<div class="row g-3 mb-4">
    <?php foreach ($stock as $s): ?>
    <div class="col-sm-6 col-lg-4">
        <div class="form-card">
            <div class="d-flex align-items-center gap-2 mb-2">
                <?= tipo_bidon_badge($s['litros']) ?>
                <h6 class="mb-0 fw-semibold"><?= h($s['nombre']) ?></h6>
            </div>
            <div class="display-5 fw-bold <?= $s['cantidad'] < 10 ? 'stock-bajo' : 'text-success' ?>">
                <?= $s['cantidad'] ?>
            </div>
            <div class="text-muted small">unidades en stock</div>
            <?php if ($s['cantidad'] < 10): ?>
            <div class="alert alert-warning py-1 small mt-2 mb-0">
                <i class="bi bi-exclamation-triangle"></i> Stock bajo
            </div>
            <?php endif; ?>

            <!-- Ajuste manual -->
            <form method="POST" class="mt-3 d-flex gap-2">
                <input type="hidden" name="accion" value="ajuste">
                <input type="hidden" name="producto_id" value="<?= $s['id'] ?>">
                <input type="number" name="cantidad" class="form-control form-control-sm" min="0" value="<?= $s['cantidad'] ?>" style="width:80px">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Ajustar</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="col-sm-6 col-lg-4">
        <div class="form-card d-flex flex-column justify-content-center align-items-center h-100" style="min-height:160px">
            <i class="bi bi-plus-circle text-primary" style="font-size:2rem"></i>
            <a href="/agua/produccion/nueva.php" class="btn btn-primary mt-2">
                Registrar producción
            </a>
        </div>
    </div>
</div>

<!-- Historial -->
<div class="table-card">
    <div class="p-3 border-bottom"><h6 class="mb-0 fw-semibold">Historial — últimos 30 días</h6></div>
    <table class="table table-hover">
        <thead><tr><th>Fecha</th><th>Producto</th><th>Cantidad</th><th>Registrado por</th><th>Observaciones</th></tr></thead>
        <tbody>
        <?php if (empty($historial)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Sin registros.</td></tr>
        <?php else: ?>
            <?php foreach ($historial as $h): ?>
            <tr>
                <td><?= formatear_fecha($h['fecha']) ?></td>
                <td><?= tipo_bidon_badge($h['litros']) ?> <?= h($h['producto']) ?></td>
                <td><strong><?= $h['cantidad'] ?></strong></td>
                <td><?= h($h['usuario'] ?? '-') ?></td>
                <td><?= h($h['observaciones'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
