<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db = obtener_db();

$stmt = $db->query("
    SELECT ci.*,
           COUNT(DISTINCT c.id) AS total_contactos,
           SUM(CASE WHEN c.intencion_voto = 'vota_nuestro' THEN 1 ELSE 0 END) AS votan,
           SUM(CASE WHEN c.intencion_voto = 'indeciso' THEN 1 ELSE 0 END) AS indecisos
    FROM circuitos ci
    LEFT JOIN contactos c ON c.circuito_id = ci.id
    GROUP BY ci.id
    ORDER BY ci.nombre
");
$circuitos = $stmt->fetchAll();

$titulo_pagina = 'Circuitos';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-map"></i> Circuitos</h4>
    <?php if (es_admin()): ?>
    <a href="/circuitos/nuevo.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Nuevo circuito
    </a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['ok'])): ?>
    <?= alerta('success', 'Circuito guardado correctamente.') ?>
<?php endif; ?>

<div class="row g-3">
<?php foreach ($circuitos as $ci): ?>
    <?php
    $pct = ($ci['meta_votos'] > 0)
        ? min(100, round($ci['votan'] / $ci['meta_votos'] * 100))
        : 0;
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title"><?= limpiar($ci['nombre']) ?></h5>
                <p class="text-muted small mb-2"><?= limpiar($ci['descripcion'] ?? '') ?></p>
                <dl class="row small mb-2">
                    <dt class="col-6">Referente</dt>
                    <dd class="col-6"><?= limpiar($ci['referente_nombre'] ?? '-') ?></dd>
                    <dt class="col-6">Teléfono</dt>
                    <dd class="col-6"><?= limpiar($ci['referente_telefono'] ?? '-') ?></dd>
                    <dt class="col-6">Total contactos</dt>
                    <dd class="col-6"><?= $ci['total_contactos'] ?></dd>
                    <dt class="col-6">Votan nuestro</dt>
                    <dd class="col-6"><strong><?= $ci['votan'] ?></strong></dd>
                    <dt class="col-6">Indecisos</dt>
                    <dd class="col-6"><span class="text-warning fw-bold"><?= $ci['indecisos'] ?></span></dd>
                    <dt class="col-6">Meta votos</dt>
                    <dd class="col-6"><?= $ci['meta_votos'] ?></dd>
                </dl>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Cobertura vs meta</span>
                        <span><?= $pct ?>%</span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>"
                             style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
            </div>
            <?php if (es_admin() || es_referente()): ?>
            <div class="card-footer d-flex gap-2">
                <a href="/circuitos/editar.php?id=<?= $ci['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> Editar
                </a>
                <a href="/contactos/listado.php?circuito=<?= $ci['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-people"></i> Contactos
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php if (empty($circuitos)): ?>
    <div class="col-12"><p class="text-muted text-center py-4">Sin circuitos registrados</p></div>
<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
