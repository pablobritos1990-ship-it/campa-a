<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();

$filtro_estado = $_GET['estado'] ?? '';
$filtro_user   = $_GET['usuario'] ?? '';

$where  = ['1=1'];
$params = [];

// Militante solo ve sus propias tareas
if ($rol === 'militante') {
    $where[]  = 't.asignada_a = ?';
    $params[] = $uid;
}
if ($filtro_estado) { $where[] = 't.estado = ?'; $params[] = $filtro_estado; }
if ($filtro_user && es_admin()) { $where[] = 't.asignada_a = ?'; $params[] = $filtro_user; }

$sql_where = implode(' AND ', $where);
$stmt = $db->prepare("
    SELECT t.*,
           u.nombre AS asignado_nombre,
           uc.nombre AS creador_nombre,
           c.nombre AS contacto_nombre, c.apellido AS contacto_apellido
    FROM tareas t
    LEFT JOIN usuarios u  ON u.id  = t.asignada_a
    LEFT JOIN usuarios uc ON uc.id = t.creado_por
    LEFT JOIN contactos c ON c.id  = t.contacto_id
    WHERE $sql_where
    ORDER BY
        CASE t.estado WHEN 'pendiente' THEN 1 WHEN 'en_curso' THEN 2 ELSE 3 END,
        t.fecha_limite ASC NULLS LAST
");
$stmt->execute($params);
$tareas = $stmt->fetchAll();

$usuarios = $db->query("SELECT id, nombre FROM usuarios WHERE activo = 1 ORDER BY nombre")->fetchAll();
$titulo_pagina = 'Tareas';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-check2-square"></i> Tareas</h4>
    <a href="/tareas/nueva.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Nueva tarea
    </a>
</div>

<?php if (isset($_GET['ok'])) echo alerta('success', 'Tarea guardada correctamente.'); ?>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-3">
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    <?php foreach (['pendiente','en_curso','completada','cancelada'] as $e): ?>
                    <option value="<?= $e ?>" <?= $filtro_estado === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (es_admin() || es_referente()): ?>
            <div class="col-sm-4">
                <select name="usuario" class="form-select form-select-sm">
                    <option value="">Todos los usuarios</option>
                    <?php foreach ($usuarios as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filtro_user == $u['id'] ? 'selected' : '' ?>><?= limpiar($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                <a href="/tareas/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Descripción</th>
                    <th class="d-none d-md-table-cell">Asignada a</th>
                    <th class="d-none d-md-table-cell">Vencimiento</th>
                    <th class="d-none d-lg-table-cell">Contacto</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($tareas)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Sin tareas</td></tr>
            <?php else: ?>
                <?php foreach ($tareas as $t): ?>
                <?php
                $vencida = $t['fecha_limite'] && $t['fecha_limite'] < date('Y-m-d')
                           && !in_array($t['estado'], ['completada','cancelada']);
                ?>
                <tr class="<?= $vencida ? 'table-danger' : '' ?>">
                    <td><?= limpiar($t['descripcion']) ?></td>
                    <td class="d-none d-md-table-cell"><?= limpiar($t['asignado_nombre'] ?? '-') ?></td>
                    <td class="d-none d-md-table-cell">
                        <?= formato_fecha($t['fecha_limite']) ?>
                        <?php if ($vencida): ?><span class="badge bg-danger ms-1">Vencida</span><?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell">
                        <?php if ($t['contacto_id']): ?>
                        <a href="/contactos/ver.php?id=<?= $t['contacto_id'] ?>">
                            <?= limpiar($t['contacto_apellido'] . ', ' . $t['contacto_nombre']) ?>
                        </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td><?= badge_estado_tarea($t['estado']) ?></td>
                    <td class="text-end">
                        <a href="/tareas/editar.php?id=<?= $t['id'] ?>"
                           class="btn btn-sm btn-outline-primary py-0">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
