<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();

$filtro_estado   = $_GET['estado']   ?? '';
$filtro_tipo     = $_GET['tipo']     ?? '';
$filtro_circuito = $_GET['circuito'] ?? '';

$where  = ['1=1'];
$params = [];

if ($rol === 'referente' && $cid) {
    $where[]  = 'a.circuito_id = ?';
    $params[] = $cid;
}
if ($filtro_estado) { $where[] = 'a.estado = ?'; $params[] = $filtro_estado; }
if ($filtro_tipo)   { $where[] = 'a.tipo = ?';   $params[] = $filtro_tipo;   }
if ($filtro_circuito && es_admin()) { $where[] = 'a.circuito_id = ?'; $params[] = $filtro_circuito; }

$sql_where = implode(' AND ', $where);
$stmt = $db->prepare("
    SELECT a.*, u.nombre AS responsable_nombre, ci.nombre AS circuito_nombre,
           COUNT(DISTINCT aa.id) AS total_asistentes
    FROM actividades a
    LEFT JOIN usuarios u   ON u.id  = a.responsable_id
    LEFT JOIN circuitos ci ON ci.id = a.circuito_id
    LEFT JOIN asistencia_actividades aa ON aa.actividad_id = a.id
    WHERE $sql_where
    GROUP BY a.id
    ORDER BY a.fecha_inicio DESC
");
$stmt->execute($params);
$actividades = $stmt->fetchAll();

$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();
$titulo_pagina = 'Actividades';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-calendar-event"></i> Actividades</h4>
    <a href="/actividades/nuevo.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Nueva actividad
    </a>
</div>

<?php if (isset($_GET['ok'])) echo alerta('success', 'Actividad guardada correctamente.'); ?>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-3">
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    <?php foreach (['planificada','en_curso','realizada','cancelada'] as $e): ?>
                    <option value="<?= $e ?>" <?= $filtro_estado === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-3">
                <select name="tipo" class="form-select form-select-sm">
                    <option value="">Todos los tipos</option>
                    <?php foreach (['volanteada','reunion','mitin','taller','puerta_a_puerta'] as $t): ?>
                    <option value="<?= $t ?>" <?= $filtro_tipo === $t ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$t)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (es_admin()): ?>
            <div class="col-sm-3">
                <select name="circuito" class="form-select form-select-sm">
                    <option value="">Todos los circuitos</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $filtro_circuito == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                <a href="/actividades/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
<?php if (empty($actividades)): ?>
    <div class="col-12"><p class="text-muted text-center py-4">Sin actividades</p></div>
<?php else: ?>
    <?php
    $estado_badges = [
        'planificada' => 'primary',
        'en_curso'    => 'warning text-dark',
        'realizada'   => 'success',
        'cancelada'   => 'secondary',
    ];
    foreach ($actividades as $a):
        $badge_col = $estado_badges[$a['estado']] ?? 'secondary';
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1">
                    <h6 class="mb-0"><?= limpiar($a['nombre']) ?></h6>
                    <span class="badge bg-<?= $badge_col ?>"><?= ucfirst($a['estado']) ?></span>
                </div>
                <p class="text-muted small mb-2">
                    <i class="bi bi-calendar3"></i> <?= formato_fecha($a['fecha_inicio']) ?>
                    &nbsp;|&nbsp;
                    <i class="bi bi-tag"></i> <?= ucfirst(str_replace('_',' ',$a['tipo'] ?? '')) ?>
                </p>
                <p class="small mb-1"><i class="bi bi-geo-alt"></i> <?= limpiar($a['lugar'] ?? '-') ?></p>
                <p class="small mb-1"><i class="bi bi-person"></i> <?= limpiar($a['responsable_nombre'] ?? '-') ?></p>
                <p class="small mb-0"><i class="bi bi-people"></i> <?= $a['total_asistentes'] ?> asistentes</p>
            </div>
            <div class="card-footer d-flex gap-2">
                <a href="/actividades/editar.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> Editar
                </a>
                <a href="/actividades/asistencia.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-info">
                    <i class="bi bi-people"></i> Asistencia
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
