<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db = obtener_db();
$buscar = trim($_GET['q'] ?? '');

$sql = "SELECT c.*, COUNT(v.id) AS total_ventas
        FROM clientes c
        LEFT JOIN ventas v ON v.cliente_id = c.id AND v.estado != 'cancelada'
        WHERE c.activo = 1";
$params = [];
if ($buscar) {
    $sql .= " AND (c.nombre LIKE ? OR c.direccion LIKE ? OR c.barrio LIKE ? OR c.telefono LIKE ?)";
    $params = array_fill(0, 4, "%$buscar%");
}
$sql .= " GROUP BY c.id ORDER BY c.nombre ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$clientes = $stmt->fetchAll();

$titulo_pagina = 'Clientes';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="GET">
            <input type="text" name="q" class="form-control" placeholder="Buscar cliente..." value="<?= h($buscar) ?>">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <a href="/agua/clientes/nuevo.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuevo cliente
    </a>
</div>

<div class="table-card">
    <table class="table table-hover">
        <thead><tr>
            <th>Nombre</th>
            <th>Dirección</th>
            <th>Barrio</th>
            <th>Teléfono</th>
            <th>Ventas</th>
            <th>Geo</th>
            <th></th>
        </tr></thead>
        <tbody>
        <?php if (empty($clientes)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">
                <?= $buscar ? 'Sin resultados para la búsqueda.' : 'No hay clientes cargados aún.' ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($clientes as $c): ?>
            <tr>
                <td><strong><?= h($c['nombre']) ?></strong></td>
                <td><?= h($c['direccion']) ?></td>
                <td><?= h($c['barrio'] ?? '-') ?></td>
                <td><?= $c['telefono'] ? '<a href="tel:' . h($c['telefono']) . '">' . h($c['telefono']) . '</a>' : '-' ?></td>
                <td><?= $c['total_ventas'] ?></td>
                <td>
                    <?php if ($c['lat'] && $c['lng']): ?>
                        <span class="badge bg-success"><i class="bi bi-geo-alt"></i> OK</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Sin geo</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="/agua/clientes/editar.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">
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
