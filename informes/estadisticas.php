<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$rol = $_SESSION['rol'];
$cid = circuito_id();

$where  = '1=1';
$params = [];
if ($rol === 'referente' && $cid) {
    $where    = 'c.circuito_id = ?';
    $params[] = $cid;
}

// Conteo por intención de voto
$stmt = $db->prepare("SELECT intencion_voto, COUNT(*) AS total FROM contactos c WHERE $where GROUP BY intencion_voto ORDER BY total DESC");
$stmt->execute($params);
$por_intencion = $stmt->fetchAll();
$total_contactos = array_sum(array_column($por_intencion, 'total'));

// Ranking de candidatos/partidos en votaria_a
$stmt = $db->prepare("
    SELECT votaria_a, COUNT(*) AS total
    FROM contactos c
    WHERE $where AND votaria_a IS NOT NULL AND votaria_a != ''
    GROUP BY votaria_a
    ORDER BY total DESC
    LIMIT 10
");
$stmt->execute($params);
$ranking_votaria = $stmt->fetchAll();

// Indecisos por circuito
$stmt = $db->query("
    SELECT ci.nombre AS circuito,
           COUNT(c.id) AS total,
           SUM(CASE WHEN c.intencion_voto = 'indeciso' THEN 1 ELSE 0 END) AS indecisos
    FROM circuitos ci
    LEFT JOIN contactos c ON c.circuito_id = ci.id
    GROUP BY ci.id
    ORDER BY ci.nombre
");
$por_circuito = $stmt->fetchAll();

// Cobertura vs meta por circuito
$stmt = $db->query("
    SELECT ci.nombre, ci.meta_votos,
           COUNT(c.id) AS total_contactos,
           SUM(CASE WHEN c.intencion_voto = 'vota_nuestro' THEN 1 ELSE 0 END) AS votan_nuestro
    FROM circuitos ci
    LEFT JOIN contactos c ON c.circuito_id = ci.id
    GROUP BY ci.id
    ORDER BY ci.nombre
");
$cobertura = $stmt->fetchAll();

// Contactos con compromiso de voto
$stmt = $db->prepare("SELECT COUNT(*) FROM contactos c WHERE $where AND compromiso_voto = 1");
$stmt->execute($params);
$con_compromiso = $stmt->fetchColumn();

// Total interacciones
$total_interacciones = $db->query("SELECT COUNT(*) FROM interacciones")->fetchColumn();

$titulo_pagina = 'Estadísticas';
include '../includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-graph-up"></i> Estadísticas</h4>

<!-- KPIs rápidos -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="fs-2 fw-bold text-primary"><?= $total_contactos ?></div>
                <div class="text-muted small">Total contactos</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <?php $votan = array_sum(array_column(array_filter($por_intencion, fn($r) => $r['intencion_voto'] === 'vota_nuestro'), 'total')); ?>
                <div class="fs-2 fw-bold text-success"><?= $votan ?></div>
                <div class="text-muted small">Votan nuestro</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="fs-2 fw-bold text-warning"><?= $con_compromiso ?></div>
                <div class="text-muted small">Con compromiso</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="fs-2 fw-bold text-info"><?= $total_interacciones ?></div>
                <div class="text-muted small">Interacciones</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Intención de voto -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><i class="bi bi-pie-chart"></i> Intención de voto</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th>Intención</th><th class="text-end">Contactos</th><th class="text-end">%</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($por_intencion as $row): ?>
                    <?php $pct = $total_contactos > 0 ? round($row['total'] / $total_contactos * 100, 1) : 0; ?>
                    <tr>
                        <td><?= badge_intencion($row['intencion_voto']) ?></td>
                        <td class="text-end"><?= $row['total'] ?></td>
                        <td class="text-end"><?= $pct ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($total_contactos > 0): ?>
                    <tr class="table-dark fw-bold">
                        <td>Total</td>
                        <td class="text-end"><?= $total_contactos ?></td>
                        <td class="text-end">100%</td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Ranking de candidatos -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header"><i class="bi bi-bar-chart-steps"></i> Ranking "votaría a"</div>
            <div class="card-body">
                <?php if (empty($ranking_votaria)): ?>
                    <p class="text-muted text-center py-3">Sin datos suficientes</p>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>#</th><th>Candidato / Partido</th><th class="text-end">Menciones</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ranking_votaria as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= limpiar($row['votaria_a']) ?></td>
                            <td class="text-end"><strong><?= $row['total'] ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Indecisos por circuito -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-question-circle"></i> Indecisos por circuito</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th>Circuito</th><th class="text-end">Total</th><th class="text-end">Indecisos</th><th class="text-end">%</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($por_circuito as $row): ?>
                    <?php $pct_ind = $row['total'] > 0 ? round($row['indecisos'] / $row['total'] * 100, 1) : 0; ?>
                    <tr>
                        <td><?= limpiar($row['circuito']) ?></td>
                        <td class="text-end"><?= $row['total'] ?></td>
                        <td class="text-end text-warning fw-bold"><?= $row['indecisos'] ?></td>
                        <td class="text-end"><?= $pct_ind ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cobertura vs meta -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-target"></i> Cobertura vs meta por circuito</div>
            <div class="card-body">
                <?php foreach ($cobertura as $row): ?>
                <?php $pct = ($row['meta_votos'] > 0) ? min(100, round($row['votan_nuestro'] / $row['meta_votos'] * 100)) : 0; ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold"><?= limpiar($row['nombre']) ?></span>
                        <span>
                            <?= $row['votan_nuestro'] ?>/<?= $row['meta_votos'] ?>
                            &nbsp;(<?= $pct ?>%)
                        </span>
                    </div>
                    <div class="progress" style="height:10px">
                        <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-danger') ?>"
                             style="width:<?= $pct ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $row['total_contactos'] ?> contactos registrados</small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
