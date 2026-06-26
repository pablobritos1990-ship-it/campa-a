<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$productos = $db->query("SELECT p.*, COALESCE(s.cantidad,0) AS stock FROM productos p LEFT JOIN stock s ON s.producto_id=p.id WHERE p.activo=1 ORDER BY p.litros")->fetchAll();

$titulo_pagina = 'Productos';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-end mb-3">
    <a href="/agua/productos/nuevo.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuevo producto
    </a>
</div>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Producto guardado. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="table-card">
    <table class="table">
        <thead><tr><th>Nombre</th><th>Litros</th><th>Precio venta</th><th>Stock</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($productos as $p): ?>
        <tr>
            <td><?= h($p['nombre']) ?></td>
            <td><?= tipo_bidon_badge($p['litros']) ?></td>
            <td><?= formatear_moneda($p['precio_venta']) ?></td>
            <td class="<?= $p['stock'] < 10 ? 'stock-bajo' : '' ?>"><?= $p['stock'] ?></td>
            <td>
                <a href="/agua/productos/editar.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil"></i>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
