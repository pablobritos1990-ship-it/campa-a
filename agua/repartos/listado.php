<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_login();

$db = obtener_db();
$sql = "SELECT r.*, u.nombre AS repartidor
        FROM repartos r LEFT JOIN usuarios u ON u.id=r.repartidor_id
        WHERE 1=1";
$params = [];
// El repartidor solo ve los suyos
if (es_repartidor()) {
    $sql .= " AND r.repartidor_id = ?";
    $params[] = usuario_id();
}
$sql .= " ORDER BY r.fecha DESC, r.creado_en DESC LIMIT 100";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$repartos = $stmt->fetchAll();

$titulo_pagina = 'Repartos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <?php if (es_admin() || es_vendedor()): ?>
    <a href="/agua/repartos/nuevo.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuevo reparto
    </a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Reparto creado. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="table-card">
    <table class="table table-hover">
        <thead><tr>
            <th>Fecha</th><th>Repartidor</th><th>Estado</th><th>Pedidos</th><th></th>
        </tr></thead>
        <tbody>
        <?php if (empty($repartos)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Sin repartos.</td></tr>
        <?php else: ?>
            <?php foreach ($repartos as $r): ?>
            <?php
                $cant = $db->prepare("SELECT COUNT(*) FROM detalle_repartos WHERE reparto_id=?");
                $cant->execute([$r['id']]);
                $cant_pedidos = $cant->fetchColumn();
                $entregados = $db->prepare("SELECT COUNT(*) FROM detalle_repartos WHERE reparto_id=? AND entregado=1");
                $entregados->execute([$r['id']]);
                $entregados = $entregados->fetchColumn();
            ?>
            <tr>
                <td><?= formatear_fecha($r['fecha']) ?></td>
                <td><?= h($r['repartidor'] ?? 'Sin asignar') ?></td>
                <td><?= estado_badge($r['estado']) ?></td>
                <td><?= $entregados ?>/<?= $cant_pedidos ?> entregados</td>
                <td>
                    <a href="/agua/repartos/ver.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i> Ver
                    </a>
                    <a href="/agua/repartos/mapa.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-map"></i> Mapa
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
