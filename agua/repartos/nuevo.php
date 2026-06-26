<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db = obtener_db();

// Pedidos confirmados sin reparto asignado
$pedidos_disponibles = $db->query("
    SELECT v.id, v.fecha, v.total, v.notas,
           c.nombre AS cliente, c.direccion, c.barrio, c.lat, c.lng,
           GROUP_CONCAT(p.litros || 'L x' || dv.cantidad, ' | ') AS detalle_str
    FROM ventas v
    JOIN clientes c ON c.id = v.cliente_id
    JOIN detalle_ventas dv ON dv.venta_id = v.id
    JOIN productos p ON p.id = dv.producto_id
    WHERE v.estado = 'confirmada'
      AND v.id NOT IN (SELECT venta_id FROM detalle_repartos)
    GROUP BY v.id
    ORDER BY c.nombre
")->fetchAll();

$repartidores = $db->query("SELECT id, nombre FROM usuarios WHERE rol='repartidor' AND activo=1 ORDER BY nombre")->fetchAll();
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha        = $_POST['fecha'] ?? date('Y-m-d');
    $repartidor_id = $_POST['repartidor_id'] !== '' ? (int)$_POST['repartidor_id'] : null;
    $notas        = trim($_POST['notas'] ?? '');
    $ventas_sel   = array_map('intval', $_POST['ventas'] ?? []);

    if (empty($ventas_sel)) $errores[] = 'Seleccioná al menos un pedido.';

    if (empty($errores)) {
        $db->prepare("INSERT INTO repartos (fecha, repartidor_id, notas) VALUES (?,?,?)")
           ->execute([$fecha, $repartidor_id, $notas]);
        $reparto_id = $db->lastInsertId();
        $stmt = $db->prepare("INSERT INTO detalle_repartos (reparto_id, venta_id, orden) VALUES (?,?,?)");
        foreach ($ventas_sel as $orden => $venta_id) {
            $stmt->execute([$reparto_id, $venta_id, $orden + 1]);
        }
        header("Location: /agua/repartos/mapa.php?id={$reparto_id}&ok=1"); exit;
    }
}

$titulo_pagina = 'Nuevo reparto';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form method="POST">
<div class="row g-3">
    <div class="col-lg-4">
        <div class="form-card">
            <h6 class="fw-semibold mb-3">Configuración del reparto</h6>
            <div class="mb-3">
                <label class="form-label">Fecha</label>
                <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Repartidor</label>
                <select name="repartidor_id" class="form-select">
                    <option value="">Sin asignar</option>
                    <?php foreach ($repartidores as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= h($r['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Notas</label>
                <textarea name="notas" class="form-control" rows="2"></textarea>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-truck"></i> Crear reparto
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="optimizarRuta()">
                    <i class="bi bi-magic"></i> Optimizar orden
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="form-card">
            <h6 class="fw-semibold mb-3">
                Pedidos disponibles
                <span class="badge bg-secondary" id="sel-count">0 seleccionados</span>
            </h6>
            <?php if (empty($pedidos_disponibles)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-inbox" style="font-size:2rem"></i><br>
                    No hay pedidos confirmados pendientes de reparto.<br>
                    <a href="/agua/ventas/listado.php?estado=pendiente" class="btn btn-sm btn-outline-primary mt-2">Ver ventas pendientes</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr>
                    <th><input type="checkbox" id="sel-all"></th>
                    <th>Cliente</th><th>Dirección</th><th>Detalle</th><th>Total</th>
                </tr></thead>
                <tbody id="tabla-pedidos">
                <?php foreach ($pedidos_disponibles as $p): ?>
                <tr data-lat="<?= $p['lat'] ?>" data-lng="<?= $p['lng'] ?>" data-id="<?= $p['id'] ?>">
                    <td>
                        <input type="checkbox" name="ventas[]" value="<?= $p['id'] ?>" class="chk-pedido">
                    </td>
                    <td><strong><?= h($p['cliente']) ?></strong></td>
                    <td><?= h($p['direccion']) ?><?= $p['barrio'] ? ' <small class="text-muted">('.h($p['barrio']).')</small>' : '' ?></td>
                    <td><small><?= h($p['detalle_str']) ?></small></td>
                    <td><?= formatear_moneda($p['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</form>

<script>
document.getElementById('sel-all')?.addEventListener('change', function() {
    document.querySelectorAll('.chk-pedido').forEach(c => c.checked = this.checked);
    actualizarContador();
});
document.querySelectorAll('.chk-pedido').forEach(c => c.addEventListener('change', actualizarContador));
function actualizarContador() {
    const n = document.querySelectorAll('.chk-pedido:checked').length;
    document.getElementById('sel-count').textContent = n + ' seleccionados';
}

function optimizarRuta() {
    // Nearest neighbor desde el primero seleccionado
    const rows = [...document.querySelectorAll('#tabla-pedidos tr')];
    const sel  = rows.filter(r => r.querySelector('.chk-pedido:checked'));
    if (sel.length < 2) return;

    const puntos = sel.map(r => ({
        el: r,
        lat: parseFloat(r.dataset.lat) || 0,
        lng: parseFloat(r.dataset.lng) || 0,
    })).filter(p => p.lat && p.lng);

    if (puntos.length < 2) return;

    const dist = (a, b) => Math.hypot(a.lat - b.lat, a.lng - b.lng);
    const visitado = new Array(puntos.length).fill(false);
    const orden = [0]; visitado[0] = true;

    for (let i = 1; i < puntos.length; i++) {
        let ultimo = orden[orden.length - 1], mejor = -1, mejorD = Infinity;
        for (let j = 0; j < puntos.length; j++) {
            if (!visitado[j] && dist(puntos[ultimo], puntos[j]) < mejorD) {
                mejorD = dist(puntos[ultimo], puntos[j]); mejor = j;
            }
        }
        orden.push(mejor); visitado[mejor] = true;
    }

    const tbody = document.getElementById('tabla-pedidos');
    orden.forEach(i => tbody.appendChild(puntos[i].el));
    alert('Ruta optimizada por cercanía geográfica.');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
