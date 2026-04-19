<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();
$id  = (int)($_GET['id'] ?? 0);

if (!$id) { header('Location: /contactos/listado.php'); exit; }

$stmt = $db->prepare("
    SELECT c.*, ci.nombre AS circuito_nombre, u.nombre AS creado_por_nombre
    FROM contactos c
    LEFT JOIN circuitos ci ON ci.id = c.circuito_id
    LEFT JOIN usuarios u   ON u.id  = c.creado_por
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { header('Location: /contactos/listado.php'); exit; }

// Control de acceso por rol
if ($rol === 'referente' && $cid && $c['circuito_id'] != $cid) {
    header('Location: /contactos/listado.php'); exit;
}
if ($rol === 'militante' && $c['creado_por'] != $uid) {
    header('Location: /contactos/listado.php'); exit;
}

// ── Procesar nueva interacción ───────────────────────────────────────────────
$msg_interaccion = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_interaccion'])) {
    $tipo           = trim($_POST['tipo_interaccion'] ?? '');
    $resumen        = trim($_POST['resumen']          ?? '');
    $proxima_accion = trim($_POST['proxima_accion']   ?? '');
    $fecha          = trim($_POST['fecha_interaccion'] ?? date('Y-m-d'));

    $tipos_validos = ['llamada','visita','whatsapp','email','otro'];
    if ($tipo && $resumen && in_array($tipo, $tipos_validos)) {
        $db->prepare("
            INSERT INTO interacciones (contacto_id, usuario_id, fecha, tipo, resumen, proxima_accion)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$id, $uid, $fecha, $tipo, $resumen, $proxima_accion ?: null]);
        $msg_interaccion = alerta('success', 'Interacción registrada correctamente.');
    } else {
        $msg_interaccion = alerta('danger', 'Tipo y resumen son obligatorios.');
    }
}

// Historial de interacciones
$stmt = $db->prepare("
    SELECT i.*, u.nombre AS usuario_nombre
    FROM interacciones i
    LEFT JOIN usuarios u ON u.id = i.usuario_id
    WHERE i.contacto_id = ?
    ORDER BY i.fecha DESC, i.created_at DESC
");
$stmt->execute([$id]);
$interacciones = $stmt->fetchAll();

$titulo_pagina   = $c['nombre'] . ' ' . $c['apellido'];
$incluir_leaflet = !empty($c['lat']) && !empty($c['lng']);
include '../includes/header.php';
?>

<?php if (isset($_GET['ok'])): ?>
    <?= alerta('success', $_GET['ok'] === 'editado' ? 'Contacto actualizado.' : 'Contacto creado correctamente.') ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-1">
            <?= limpiar($c['nombre'] . ' ' . $c['apellido']) ?>
            <?= badge_intencion($c['intencion_voto']) ?>
        </h4>
        <small class="text-muted">
            Circuito: <?= limpiar($c['circuito_nombre'] ?? 'Sin asignar') ?>
            &nbsp;|&nbsp; Creado por: <?= limpiar($c['creado_por_nombre'] ?? '-') ?>
            &nbsp;|&nbsp; <?= formato_fecha(substr($c['created_at'], 0, 10)) ?>
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="/contactos/editar.php?id=<?= $id ?>" class="btn btn-sm btn-primary">
            <i class="bi bi-pencil"></i> Editar
        </a>
        <a href="/contactos/listado.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Datos personales -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white py-2"><i class="bi bi-person"></i> Datos personales</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">DNI</dt><dd class="col-sm-7"><?= limpiar($c['dni'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Fecha de nac.</dt><dd class="col-sm-7"><?= formato_fecha($c['fecha_nacimiento']) ?> <?= $c['fecha_nacimiento'] ? '(' . calcular_edad($c['fecha_nacimiento']) . ')' : '' ?></dd>
                    <dt class="col-sm-5">Celular</dt><dd class="col-sm-7"><?= limpiar($c['telefono_movil'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Teléfono fijo</dt><dd class="col-sm-7"><?= limpiar($c['telefono_fijo'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Email</dt><dd class="col-sm-7"><?= limpiar($c['email'] ?? '-') ?></dd>
                    <dt class="col-sm-5">WhatsApp</dt><dd class="col-sm-7"><?= limpiar($c['whatsapp'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Facebook</dt><dd class="col-sm-7"><?= limpiar($c['facebook'] ?? '-') ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <!-- Dirección -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-secondary text-white py-2"><i class="bi bi-house"></i> Dirección</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Dirección</dt>
                    <dd class="col-sm-7">
                        <?= limpiar(trim(($c['calle'] ?? '') . ' ' . ($c['numero'] ?? ''))) ?: '-' ?>
                    </dd>
                    <dt class="col-sm-5">Barrio</dt><dd class="col-sm-7"><?= limpiar($c['barrio'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Localidad</dt><dd class="col-sm-7"><?= limpiar($c['localidad'] ?? '-') ?></dd>
                    <dt class="col-sm-5">CP</dt><dd class="col-sm-7"><?= limpiar($c['codigo_postal'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Coordenadas</dt>
                    <dd class="col-sm-7">
                        <?php if ($c['lat'] && $c['lng']): ?>
                            <?= round($c['lat'],5) ?>, <?= round($c['lng'],5) ?>
                        <?php else: ?>-<?php endif; ?>
                    </dd>
                </dl>
                <?php if ($c['lat'] && $c['lng']): ?>
                <div id="mini-mapa" style="height:180px;border-radius:6px;margin-top:10px"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Perfil político -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-success text-white py-2"><i class="bi bi-bar-chart"></i> Perfil político</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Intención</dt>
                    <dd class="col-sm-7"><?= badge_intencion($c['intencion_voto']) ?></dd>
                    <?php if ($c['votaria_a']): ?>
                    <dt class="col-sm-5">Votaría a</dt>
                    <dd class="col-sm-7"><strong><?= limpiar($c['votaria_a']) ?></strong></dd>
                    <?php endif; ?>
                    <dt class="col-sm-5">Nivel apoyo</dt>
                    <dd class="col-sm-7">
                        <?php for ($s=1;$s<=5;$s++): ?>
                        <i class="bi bi-star<?= $s <= $c['nivel_apoyo'] ? '-fill text-warning' : '' ?>"></i>
                        <?php endfor; ?>
                    </dd>
                    <dt class="col-sm-5">Motivo</dt>
                    <dd class="col-sm-7"><?= limpiar($c['motivo_voto'] ?? '-') ?></dd>
                    <dt class="col-sm-5">Compromiso voto</dt>
                    <dd class="col-sm-7"><?= $c['compromiso_voto'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></dd>
                    <dt class="col-sm-5">Asiste reuniones</dt>
                    <dd class="col-sm-7"><?= $c['asiste_reuniones'] ? '<span class="badge bg-info">Sí</span>' : 'No' ?></dd>
                    <dt class="col-sm-5">Es referente</dt>
                    <dd class="col-sm-7"><?= $c['es_referente'] ? '<span class="badge bg-warning text-dark">Sí</span>' : 'No' ?></dd>
                    <dt class="col-sm-5">Contacto pref.</dt>
                    <dd class="col-sm-7"><?= limpiar($c['medio_contacto_preferido'] ?? '-') ?></dd>
                </dl>
                <?php if ($c['observaciones']): ?>
                <hr class="my-2">
                <p class="mb-0 small text-muted"><strong>Observaciones:</strong> <?= limpiar($c['observaciones']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Historial de interacciones -->
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-info text-white py-2">
                <i class="bi bi-chat-dots"></i> Interacciones (<?= count($interacciones) ?>)
            </div>
            <div class="card-body" style="max-height:320px;overflow-y:auto">
                <?= $msg_interaccion ?>
                <?php if (empty($interacciones)): ?>
                    <p class="text-muted text-center py-3">Sin interacciones registradas</p>
                <?php else: ?>
                    <?php foreach ($interacciones as $i): ?>
                    <div class="border-start border-3 border-info ps-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-secondary"><?= limpiar($i['tipo']) ?></span>
                            <small class="text-muted"><?= formato_fecha($i['fecha']) ?></small>
                        </div>
                        <p class="mb-1 mt-1"><?= limpiar($i['resumen']) ?></p>
                        <?php if ($i['proxima_accion']): ?>
                        <small class="text-primary"><i class="bi bi-arrow-right"></i> <?= limpiar($i['proxima_accion']) ?></small>
                        <?php endif; ?>
                        <div class="text-muted" style="font-size:.75rem">por <?= limpiar($i['usuario_nombre'] ?? '-') ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <!-- Formulario nueva interacción -->
            <div class="card-footer bg-light">
                <form method="POST" novalidate>
                    <div class="row g-2">
                        <div class="col-6">
                            <select name="tipo_interaccion" class="form-select form-select-sm" required>
                                <option value="">Tipo...</option>
                                <?php foreach (['llamada','visita','whatsapp','email','otro'] as $t): ?>
                                <option value="<?= $t ?>"><?= ucfirst($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <input type="date" name="fecha_interaccion" class="form-control form-control-sm"
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-12">
                            <textarea name="resumen" class="form-control form-control-sm" rows="2"
                                      placeholder="Resumen de la interacción..." required></textarea>
                        </div>
                        <div class="col-12">
                            <input type="text" name="proxima_accion" class="form-control form-control-sm"
                                   placeholder="Próxima acción (opcional)">
                        </div>
                        <div class="col-12">
                            <button type="submit" name="agregar_interaccion" class="btn btn-sm btn-info w-100">
                                <i class="bi bi-plus-lg"></i> Registrar interacción
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($c['lat'] && $c['lng']):
$lat = (float)$c['lat'];
$lng = (float)$c['lng'];
$script_extra = <<<JS
var miniMapa = L.map('mini-mapa', {zoomControl:false, scrollWheelZoom:false}).setView([$lat, $lng], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap'}).addTo(miniMapa);
L.marker([$lat, $lng]).addTo(miniMapa);
JS;
endif;
include '../includes/footer.php'; ?>
