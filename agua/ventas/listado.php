<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db = obtener_db();
$estado_filtro = $_GET['estado'] ?? '';
$buscar = trim($_GET['q'] ?? '');

$sql = "SELECT v.*, c.nombre AS cliente
        FROM ventas v JOIN clientes c ON c.id = v.cliente_id
        WHERE 1=1";
$params = [];
if ($estado_filtro) { $sql .= " AND v.estado = ?"; $params[] = $estado_filtro; }
if ($buscar) { $sql .= " AND c.nombre LIKE ?"; $params[] = "%$buscar%"; }
$sql .= " ORDER BY v.creado_en DESC LIMIT 200";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$ventas = $stmt->fetchAll();

$contadores = $db->query("SELECT estado, COUNT(*) as n FROM ventas GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);

$titulo_pagina = 'Ventas';
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Venta registrada correctamente. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap">
        <a href="?estado=" class="btn btn-sm <?= !$estado_filtro ? 'btn-secondary' : 'btn-outline-secondary' ?>">Todas</a>
        <a href="?estado=pendiente" class="btn btn-sm <?= $estado_filtro==='pendiente' ? 'btn-warning' : 'btn-outline-warning' ?>">
            Pendientes <?= isset($contadores['pendiente']) ? "({$contadores['pendiente']})" : '' ?>
        </a>
        <a href="?estado=confirmada" class="btn btn-sm <?= $estado_filtro==='confirmada' ? 'btn-info' : 'btn-outline-info' ?>">
            Confirmadas
        </a>
        <a href="?estado=entregada" class="btn btn-sm <?= $estado_filtro==='entregada' ? 'btn-success' : 'btn-outline-success' ?>">
            Entregadas
        </a>
    </div>
    <a href="/agua/ventas/nueva.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nueva venta
    </a>
</div>

<div class="table-card">
    <table class="table table-hover">
        <thead><tr>
            <th>#</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th></th>
        </tr></thead>
        <tbody>
        <?php if (empty($ventas)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Sin ventas.</td></tr>
        <?php else: ?>
            <?php foreach ($ventas as $v): ?>
            <tr>
                <td>#<?= $v['id'] ?></td>
                <td><?= h($v['cliente']) ?></td>
                <td><?= formatear_fecha($v['fecha']) ?></td>
                <td><?= formatear_moneda($v['total']) ?></td>
                <td><?= estado_badge($v['estado']) ?></td>
                <td>
                    <a href="/agua/ventas/ver.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
