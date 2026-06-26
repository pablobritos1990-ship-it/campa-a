<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$usuarios = $db->query("SELECT * FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();

$titulo_pagina = 'Usuarios';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-end mb-3">
    <a href="/agua/usuarios/nuevo.php" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuevo usuario
    </a>
</div>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    Usuario guardado. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="table-card">
    <table class="table">
        <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
        <tr>
            <td><?= h($u['nombre']) ?></td>
            <td><?= h($u['email']) ?></td>
            <td><?= rol_badge($u['rol']) ?></td>
            <td>
                <a href="/agua/usuarios/editar.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil"></i>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
