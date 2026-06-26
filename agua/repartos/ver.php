<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_login();

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);

$reparto = $db->prepare("SELECT r.*, u.nombre AS repartidor FROM repartos r LEFT JOIN usuarios u ON u.id=r.repartidor_id WHERE r.id=?");
$reparto->execute([$id]);
$reparto = $reparto->fetch();
if (!$reparto) { header('Location: /agua/repartos/listado.php'); exit; }

// Si es repartidor, solo puede ver el suyo
if (es_repartidor() && $reparto['repartidor_id'] != usuario_id()) {
    header('Location: /agua/repartos/listado.php'); exit;
}

$detalle = $db->prepare("
    SELECT dr.id, dr.orden, dr.entregado, dr.notas_entrega,
           v.id AS venta_id, v.total,
           c.nombre AS cliente, c.direccion, c.barrio, c.telefono,
           GROUP_CONCAT(p.litros || 'L x' || dv.cantidad, ' + ') AS productos_str
    FROM detalle_repartos dr
    JOIN ventas v ON v.id=dr.venta_id
    JOIN clientes c ON c.id=v.cliente_id
    JOIN detalle_ventas dv ON dv.venta_id=v.id
    JOIN productos p ON p.id=dv.producto_id
    WHERE dr.reparto_id=?
    GROUP BY dr.id
    ORDER BY dr.orden
");
$detalle->execute([$id]);
$detalle = $detalle->fetchAll();

// Marcar como entregado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'marcar') {
        $dr_id = (int)$_POST['detalle_id'];
        $nota  = trim($_POST['nota_entrega'] ?? '');
        $db->prepare("UPDATE detalle_repartos SET entregado=1, notas_entrega=? WHERE id=? AND reparto_id=?")
           ->execute([$nota, $dr_id, $id]);
        // Actualizar estado de la venta
        $venta_id = (int)$_POST['venta_id'];
        $db->prepare("UPDATE ventas SET estado='entregada' WHERE id=?")->execute([$venta_id]);
        // Descontar stock
        $items = $db->prepare("SELECT producto_id, cantidad FROM detalle_ventas WHERE venta_id=?");
        $items->execute([$venta_id]);
        foreach ($items->fetchAll() as $item) {
            actualizar_stock($db, $item['producto_id'], -$item['cantidad']);
        }
        header("Location: /agua/repartos/ver.php?id={$id}&ok=1"); exit;
    }
    if (($_POST['accion'] ?? '') === 'estado' && es_admin()) {
        $nuevo = $_POST['nuevo_estado'];
        if (in_array($nuevo, ['planificado','en_curso','completado'])) {
            $db->prepare("UPDATE repartos SET estado=? WHERE id=?")->execute([$nuevo, $id]);
            header("Location: /agua/repartos/ver.php?id={$id}&ok=estado"); exit;
        }
    }
}

$total_pedidos   = count($detalle);
$total_entregados = count(array_filter($detalle, fn($d) => $d['entregado']));

$titulo_pagina = "Reparto #$id";
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Actualizado correctamente. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col">
        <div class="form-card">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Reparto #<?= $id ?> — <?= formatear_fecha($reparto['fecha']) ?></h5>
                    <div class="d-flex gap-2 align-items-center">
                        <?= estado_badge($reparto['estado']) ?>
                        <span class="text-muted small">
                            <?= $total_entregados ?>/<?= $total_pedidos ?> entregados
                        </span>
                    </div>
                </div>
                <div class="text-muted">
                    <i class="bi bi-person"></i> <?= h($reparto['repartidor'] ?? 'Sin asignar') ?>
                </div>
                <?php if (es_admin()): ?>
                <form method="POST" class="d-flex gap-2 align-items-center">
                    <input type="hidden" name="accion" value="estado">
                    <select name="nuevo_estado" class="form-select form-select-sm" style="width:140px">
                        <option value="planificado" <?= $reparto['estado']==='planificado'?'selected':'' ?>>Planificado</option>
                        <option value="en_curso"    <?= $reparto['estado']==='en_curso'?'selected':'' ?>>En curso</option>
                        <option value="completado"  <?= $reparto['estado']==='completado'?'selected':'' ?>>Completado</option>
                    </select>
                    <button class="btn btn-sm btn-outline-primary">Cambiar</button>
                </form>
                <?php endif; ?>
                <a href="/agua/repartos/mapa.php?id=<?= $id ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-map"></i> Ver en mapa
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Progress bar -->
<div class="mb-3">
    <div class="progress" style="height:8px">
        <div class="progress-bar bg-success" style="width:<?= $total_pedidos ? round($total_entregados/$total_pedidos*100) : 0 ?>%"></div>
    </div>
</div>

<!-- Detalle de pedidos -->
<div class="row g-3">
<?php foreach ($detalle as $d): ?>
<div class="col-md-6 col-lg-4">
    <div class="form-card <?= $d['entregado'] ? 'border-success' : '' ?>">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <div class="fw-semibold"><?= $d['orden'] ?>. <?= h($d['cliente']) ?></div>
                <div class="text-muted small"><?= h($d['direccion']) ?><?= $d['barrio'] ? ' ('.$d['barrio'].')' : '' ?></div>
                <?php if ($d['telefono']): ?>
                <div><a href="tel:<?= h($d['telefono']) ?>" class="small"><i class="bi bi-telephone"></i> <?= h($d['telefono']) ?></a></div>
                <?php endif; ?>
            </div>
            <?php if ($d['entregado']): ?>
            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Entregado</span>
            <?php else: ?>
            <span class="badge bg-warning text-dark">Pendiente</span>
            <?php endif; ?>
        </div>
        <div class="small text-muted mb-2"><?= h($d['productos_str']) ?></div>
        <div class="fw-semibold mb-2"><?= formatear_moneda($d['total']) ?></div>
        <?php if (!$d['entregado']): ?>
        <form method="POST" class="d-flex gap-1">
            <input type="hidden" name="accion" value="marcar">
            <input type="hidden" name="detalle_id" value="<?= $d['id'] ?>">
            <input type="hidden" name="venta_id" value="<?= $d['venta_id'] ?>">
            <input type="text" name="nota_entrega" class="form-control form-control-sm" placeholder="Nota (opcional)">
            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('¿Marcar como entregado?')">
                <i class="bi bi-check"></i>
            </button>
        </form>
        <?php elseif ($d['notas_entrega']): ?>
        <div class="text-muted small"><i class="bi bi-chat-left-text"></i> <?= h($d['notas_entrega']) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<a href="/agua/repartos/listado.php" class="btn btn-outline-secondary mt-3">
    <i class="bi bi-arrow-left"></i> Volver a repartos
</a>

<?php include __DIR__ . '/../includes/footer.php'; ?>
