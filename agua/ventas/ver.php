<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);

$venta = $db->prepare("SELECT v.*, c.nombre AS cliente, c.direccion, c.telefono FROM ventas v JOIN clientes c ON c.id=v.cliente_id WHERE v.id=?");
$venta->execute([$id]);
$venta = $venta->fetch();
if (!$venta) { header('Location: /agua/ventas/listado.php'); exit; }

$detalle = $db->prepare("SELECT dv.*, p.nombre AS producto, p.litros FROM detalle_ventas dv JOIN productos p ON p.id=dv.producto_id WHERE dv.venta_id=?");
$detalle->execute([$id]);
$detalle = $detalle->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && es_admin()) {
    $nuevo_estado = $_POST['estado'] ?? '';
    $estados_validos = ['pendiente','confirmada','entregada','cancelada'];
    if (in_array($nuevo_estado, $estados_validos)) {
        $db->prepare("UPDATE ventas SET estado=? WHERE id=?")->execute([$nuevo_estado, $id]);
        // Si se entregó, restar del stock
        if ($nuevo_estado === 'entregada' && $venta['estado'] !== 'entregada') {
            foreach ($detalle as $d) {
                actualizar_stock($db, $d['producto_id'], -$d['cantidad']);
            }
        }
        // Si se pasa de entregada a otro estado, devolver stock
        if ($venta['estado'] === 'entregada' && $nuevo_estado !== 'entregada') {
            foreach ($detalle as $d) {
                actualizar_stock($db, $d['producto_id'], $d['cantidad']);
            }
        }
        header("Location: /agua/ventas/ver.php?id={$id}&ok=estado"); exit;
    }
}

$titulo_pagina = "Venta #$id";
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Cambios guardados. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="form-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h5 class="mb-1">Venta #<?= $id ?></h5>
                    <div><?= estado_badge($venta['estado']) ?></div>
                </div>
                <div class="text-end">
                    <div class="text-muted small"><?= formatear_fecha($venta['fecha']) ?></div>
                    <div class="fw-bold fs-4"><?= formatear_moneda($venta['total']) ?></div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <div class="text-muted small">Cliente</div>
                    <div class="fw-semibold"><?= h($venta['cliente']) ?></div>
                    <div class="text-muted small"><?= h($venta['direccion']) ?></div>
                </div>
                <?php if ($venta['telefono']): ?>
                <div class="col-sm-6">
                    <div class="text-muted small">Teléfono</div>
                    <a href="tel:<?= h($venta['telefono']) ?>"><?= h($venta['telefono']) ?></a>
                </div>
                <?php endif; ?>
                <?php if ($venta['notas']): ?>
                <div class="col-12">
                    <div class="text-muted small">Notas</div>
                    <div><?= h($venta['notas']) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <table class="table table-sm">
                <thead><tr><th>Producto</th><th>Cant.</th><th>Precio unit.</th><th>Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($detalle as $d): ?>
                <tr>
                    <td><?= tipo_bidon_badge($d['litros']) ?> <?= h($d['producto']) ?></td>
                    <td><?= $d['cantidad'] ?></td>
                    <td><?= formatear_moneda($d['precio_unitario']) ?></td>
                    <td><?= formatear_moneda($d['cantidad'] * $d['precio_unitario']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-light">
                    <td colspan="3" class="text-end fw-bold">Total</td>
                    <td class="fw-bold"><?= formatear_moneda($venta['total']) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (es_admin()): ?>
    <div class="col-lg-4">
        <div class="form-card">
            <h6 class="fw-semibold mb-3">Cambiar estado</h6>
            <form method="POST">
                <div class="d-grid gap-2">
                    <?php
                    $estados = ['pendiente'=>['warning','Pendiente'], 'confirmada'=>['info','Confirmada'],
                                'entregada'=>['success','Entregada'], 'cancelada'=>['danger','Cancelada']];
                    foreach ($estados as $est => [$color, $label]):
                        $activo = $venta['estado'] === $est;
                    ?>
                    <button type="submit" name="estado" value="<?= $est ?>"
                            class="btn btn-<?= $activo ? $color : 'outline-'.$color ?>"
                            <?= $activo ? 'disabled' : '' ?>>
                        <?= $label ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                <p class="text-muted small mt-2 mb-0">
                    Al marcar como <strong>Entregada</strong> se descuenta del stock automáticamente.
                </p>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<a href="/agua/ventas/listado.php" class="btn btn-outline-secondary mt-2">
    <i class="bi bi-arrow-left"></i> Volver a ventas
</a>

<?php include __DIR__ . '/../includes/footer.php'; ?>
