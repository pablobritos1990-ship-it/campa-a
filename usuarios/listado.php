<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();
verificar_rol(['admin']);

$db = obtener_db();

// Activar/desactivar usuario
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    $db->prepare("UPDATE usuarios SET activo = CASE WHEN activo = 1 THEN 0 ELSE 1 END WHERE id = ?")
       ->execute([$toggle_id]);
    header('Location: /usuarios/listado.php');
    exit;
}

$stmt = $db->query("
    SELECT u.*, ci.nombre AS circuito_nombre
    FROM usuarios u
    LEFT JOIN circuitos ci ON ci.id = u.circuito_id
    ORDER BY u.rol, u.nombre
");
$usuarios = $stmt->fetchAll();

$titulo_pagina = 'Usuarios';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-gear"></i> Usuarios</h4>
    <a href="/usuarios/nuevo.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Nuevo usuario
    </a>
</div>

<?php if (isset($_GET['ok'])) echo alerta('success', 'Usuario guardado correctamente.'); ?>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th class="d-none d-md-table-cell">Teléfono</th>
                    <th>Rol</th>
                    <th class="d-none d-lg-table-cell">Circuito</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr class="<?= !$u['activo'] ? 'table-secondary text-muted' : '' ?>">
                <td><?= limpiar($u['nombre']) ?></td>
                <td><?= limpiar($u['email']) ?></td>
                <td class="d-none d-md-table-cell"><?= limpiar($u['telefono'] ?? '-') ?></td>
                <td>
                    <span class="badge bg-<?= $u['rol'] === 'admin' ? 'danger' : ($u['rol'] === 'referente' ? 'warning text-dark' : 'secondary') ?>">
                        <?= $u['rol'] ?>
                    </span>
                </td>
                <td class="d-none d-lg-table-cell"><?= limpiar($u['circuito_nombre'] ?? '-') ?></td>
                <td>
                    <?php if ($u['activo']): ?>
                        <span class="badge bg-success">Activo</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Inactivo</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <a href="/usuarios/editar.php?id=<?= $u['id'] ?>"
                       class="btn btn-sm btn-outline-primary py-0">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="/usuarios/listado.php?toggle=<?= $u['id'] ?>"
                       class="btn btn-sm <?= $u['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?> py-0"
                       onclick="return confirm('<?= $u['activo'] ? '¿Desactivar usuario?' : '¿Activar usuario?' ?>')">
                        <i class="bi bi-<?= $u['activo'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
