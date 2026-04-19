<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();

// ── Tareas pendientes del usuario logueado ───────────────────────────────────
$stmt = $db->prepare("
    SELECT t.*, u.nombre AS asignado_nombre
    FROM tareas t
    LEFT JOIN usuarios u ON u.id = t.asignada_a
    WHERE t.asignada_a = ?
      AND t.estado IN ('pendiente','en_curso')
    ORDER BY t.fecha_limite ASC
    LIMIT 10
");
$stmt->execute([$uid]);
$tareas_pendientes = $stmt->fetchAll();

// ── Últimos contactos agregados ──────────────────────────────────────────────
$sql_contactos = "SELECT c.*, ci.nombre AS circuito_nombre
                  FROM contactos c
                  LEFT JOIN circuitos ci ON ci.id = c.circuito_id";
$params = [];
if ($rol === 'referente' && $cid) {
    $sql_contactos .= " WHERE c.circuito_id = ?";
    $params[] = $cid;
} elseif ($rol === 'militante') {
    $sql_contactos .= " WHERE c.creado_por = ?";
    $params[] = $uid;
}
$sql_contactos .= " ORDER BY c.created_at DESC LIMIT 8";
$stmt = $db->prepare($sql_contactos);
$stmt->execute($params);
$ultimos_contactos = $stmt->fetchAll();

// ── Resumen de intenciones de voto ───────────────────────────────────────────
$sql_iv = "SELECT intencion_voto, COUNT(*) AS total FROM contactos";
$iv_params = [];
if ($rol === 'referente' && $cid) {
    $sql_iv .= " WHERE circuito_id = ?";
    $iv_params[] = $cid;
} elseif ($rol === 'militante') {
    $sql_iv .= " WHERE creado_por = ?";
    $iv_params[] = $uid;
}
$sql_iv .= " GROUP BY intencion_voto ORDER BY total DESC";
$stmt = $db->prepare($sql_iv);
$stmt->execute($iv_params);
$intenciones = $stmt->fetchAll();

// ── Próximas actividades ─────────────────────────────────────────────────────
$sql_act = "SELECT a.*, u.nombre AS responsable_nombre, ci.nombre AS circuito_nombre
            FROM actividades a
            LEFT JOIN usuarios u ON u.id = a.responsable_id
            LEFT JOIN circuitos ci ON ci.id = a.circuito_id
            WHERE a.estado IN ('planificada','en_curso')
              AND a.fecha_inicio >= date('now')";
$act_params = [];
if ($rol === 'referente' && $cid) {
    $sql_act .= " AND a.circuito_id = ?";
    $act_params[] = $cid;
}
$sql_act .= " ORDER BY a.fecha_inicio ASC LIMIT 5";
$stmt = $db->prepare($sql_act);
$stmt->execute($act_params);
$proximas_actividades = $stmt->fetchAll();

// Total de contactos
$total_contactos = $db->query("SELECT COUNT(*) FROM contactos")->fetchColumn();

$titulo_pagina = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="row mb-3">
    <div class="col">
        <h4 class="mb-0">
            <i class="bi bi-speedometer2"></i>
            Bienvenido, <?= limpiar($_SESSION['nombre']) ?>
        </h4>
        <small class="text-muted">
            <?= date('l j \d\e F \d\e Y') ?>
        </small>
    </div>
</div>

<!-- Tarjetas de resumen rápido -->
<div class="row g-3 mb-4">
    <?php
    $total_iv = array_sum(array_column($intenciones, 'total'));
    $map_iv   = array_column($intenciones, 'total', 'intencion_voto');
    $votan    = $map_iv['vota_nuestro'] ?? 0;
    $indecisos= $map_iv['indeciso'] ?? 0;
    $otros    = $map_iv['vota_otro'] ?? 0;
    ?>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 text-center">
            <div class="card-body">
                <div class="fs-1 text-primary fw-bold"><?= $total_iv ?></div>
                <div class="text-muted small">Total contactos</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 text-center">
            <div class="card-body">
                <div class="fs-1 text-success fw-bold"><?= $votan ?></div>
                <div class="text-muted small">Votan nuestro</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 text-center">
            <div class="card-body">
                <div class="fs-1 text-warning fw-bold"><?= $indecisos ?></div>
                <div class="text-muted small">Indecisos</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 text-center">
            <div class="card-body">
                <div class="fs-1 text-danger fw-bold"><?= $otros ?></div>
                <div class="text-muted small">Votan otro</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Tareas pendientes -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-check2-square text-primary"></i> Mis tareas pendientes</span>
                <a href="/tareas/listado.php" class="btn btn-sm btn-outline-primary">Ver todas</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($tareas_pendientes)): ?>
                    <p class="text-muted text-center py-4">Sin tareas pendientes</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($tareas_pendientes as $t): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-start">
                            <div>
                                <div><?= limpiar($t['descripcion']) ?></div>
                                <?php if ($t['fecha_limite']): ?>
                                <small class="text-muted">
                                    <i class="bi bi-calendar3"></i>
                                    <?= formato_fecha($t['fecha_limite']) ?>
                                </small>
                                <?php endif; ?>
                            </div>
                            <?= badge_estado_tarea($t['estado']) ?>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Últimos contactos -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-plus text-success"></i> Últimos contactos</span>
                <a href="/contactos/listado.php" class="btn btn-sm btn-outline-success">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ultimos_contactos)): ?>
                    <p class="text-muted text-center py-4">Sin contactos aún</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($ultimos_contactos as $c): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <a href="/contactos/ver.php?id=<?= $c['id'] ?>" class="text-decoration-none">
                                    <?= limpiar($c['nombre'] . ' ' . $c['apellido']) ?>
                                </a>
                                <br><small class="text-muted"><?= limpiar($c['circuito_nombre'] ?? '-') ?></small>
                            </div>
                            <?= badge_intencion($c['intencion_voto']) ?>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Próximas actividades -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event text-warning"></i> Próximas actividades</span>
                <a href="/actividades/listado.php" class="btn btn-sm btn-outline-warning">Ver todas</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($proximas_actividades)): ?>
                    <p class="text-muted text-center py-4">Sin actividades próximas</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($proximas_actividades as $a): ?>
                        <li class="list-group-item">
                            <div class="fw-semibold"><?= limpiar($a['nombre']) ?></div>
                            <small class="text-muted">
                                <i class="bi bi-calendar3"></i> <?= formato_fecha($a['fecha_inicio']) ?>
                                &nbsp;|&nbsp;
                                <i class="bi bi-geo-alt"></i> <?= limpiar($a['lugar'] ?? '-') ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Intención de voto -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <i class="bi bi-pie-chart text-info"></i> Intención de voto
            </div>
            <div class="card-body">
                <?php if (empty($intenciones)): ?>
                    <p class="text-muted text-center">Sin datos</p>
                <?php else: ?>
                    <?php foreach ($intenciones as $iv): ?>
                    <?php
                        $pct = $total_iv > 0 ? round($iv['total'] / $total_iv * 100) : 0;
                        $colores = [
                            'vota_nuestro' => 'success',
                            'vota_otro'    => 'danger',
                            'indeciso'     => 'warning',
                            'no_vota'      => 'secondary',
                            'no_responde'  => 'dark',
                        ];
                        $col = $colores[$iv['intencion_voto']] ?? 'secondary';
                    ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= badge_intencion($iv['intencion_voto']) ?></span>
                            <span><?= $iv['total'] ?> (<?= $pct ?>%)</span>
                        </div>
                        <div class="progress" style="height:8px">
                            <div class="progress-bar bg-<?= $col ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
