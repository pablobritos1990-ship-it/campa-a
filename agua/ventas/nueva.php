<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db       = obtener_db();
$clientes = $db->query("SELECT id, nombre, direccion FROM clientes WHERE activo=1 ORDER BY nombre")->fetchAll();
$productos = $db->query("SELECT p.*, COALESCE(s.cantidad,0) AS stock FROM productos p LEFT JOIN stock s ON s.producto_id=p.id WHERE p.activo=1")->fetchAll();
$errores  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente_id  = (int)($_POST['cliente_id'] ?? 0);
    $fecha       = $_POST['fecha'] ?? date('Y-m-d');
    $notas       = trim($_POST['notas'] ?? '');
    $cantidades  = $_POST['cant'] ?? [];
    $precios     = $_POST['precio'] ?? [];

    if (!$cliente_id) $errores[] = 'Seleccioná un cliente.';

    $items = [];
    foreach ($productos as $p) {
        $cant = (int)($cantidades[$p['id']] ?? 0);
        $precio = (float)($precios[$p['id']] ?? $p['precio_venta']);
        if ($cant > 0) $items[] = ['producto_id'=>$p['id'],'cantidad'=>$cant,'precio'=>$precio];
    }
    if (empty($items)) $errores[] = 'Agregá al menos un producto.';

    if (empty($errores)) {
        $total = array_sum(array_map(fn($i) => $i['cantidad'] * $i['precio'], $items));
        $db->prepare("INSERT INTO ventas (cliente_id, fecha, total, estado, notas, usuario_id) VALUES (?,?,?,'pendiente',?,?)")
           ->execute([$cliente_id, $fecha, $total, $notas, usuario_id()]);
        $venta_id = $db->lastInsertId();
        $stmt = $db->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario) VALUES (?,?,?,?)");
        foreach ($items as $i) {
            $stmt->execute([$venta_id, $i['producto_id'], $i['cantidad'], $i['precio']]);
        }
        header("Location: /agua/ventas/ver.php?id={$venta_id}&ok=1"); exit;
    }
}

$titulo_pagina = 'Nueva venta';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form method="POST">
<div class="row g-3">
    <div class="col-lg-7">
        <div class="form-card mb-3">
            <h6 class="fw-semibold mb-3">Datos del pedido</h6>
            <div class="row g-3">
                <div class="col-sm-8">
                    <label class="form-label">Cliente *</label>
                    <select name="cliente_id" class="form-select" required>
                        <option value="">Seleccioná un cliente...</option>
                        <?php foreach($clientes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($_POST['cliente_id']??0)==$c['id']?'selected':'' ?>>
                            <?= h($c['nombre']) ?> — <?= h($c['direccion']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4">
                    <label class="form-label">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= $_POST['fecha'] ?? date('Y-m-d') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notas</label>
                    <input type="text" name="notas" class="form-control" value="<?= h($_POST['notas']??'') ?>" placeholder="Observaciones opcionales">
                </div>
            </div>
        </div>

        <div class="form-card">
            <h6 class="fw-semibold mb-3">Productos</h6>
            <table class="table">
                <thead><tr>
                    <th>Producto</th><th>Stock</th><th>Cantidad</th><th>Precio unit.</th><th>Subtotal</th>
                </tr></thead>
                <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td>
                        <?= tipo_bidon_badge($p['litros']) ?>
                        <span class="ms-1"><?= h($p['nombre']) ?></span>
                    </td>
                    <td><?= $p['stock'] < 5 ? '<span class="stock-bajo">'.$p['stock'].'</span>' : $p['stock'] ?></td>
                    <td style="width:100px">
                        <input type="number" name="cant[<?= $p['id'] ?>]" class="form-control form-control-sm cant-input"
                               data-precio="<?= $p['precio_venta'] ?>" data-id="<?= $p['id'] ?>"
                               min="0" value="<?= (int)($_POST['cant'][$p['id']]??0) ?>">
                    </td>
                    <td style="width:110px">
                        <input type="number" name="precio[<?= $p['id'] ?>]" id="precio-<?= $p['id'] ?>" class="form-control form-control-sm"
                               step="0.01" value="<?= $_POST['precio'][$p['id']] ?? $p['precio_venta'] ?>">
                    </td>
                    <td id="sub-<?= $p['id'] ?>" class="fw-semibold">—</td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="form-card sticky-top" style="top:80px">
            <h6 class="fw-semibold mb-3">Resumen</h6>
            <div id="resumen-items" class="mb-3 text-muted small">Agregá productos para ver el resumen.</div>
            <hr>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Total</strong>
                <strong class="fs-4" id="total-venta">$0</strong>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg">
                <i class="bi bi-check-circle"></i> Confirmar venta
            </button>
            <a href="/agua/ventas/listado.php" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
        </div>
    </div>
</div>
</form>

<script>
function actualizarTotales() {
    let total = 0;
    const items = [];
    document.querySelectorAll('.cant-input').forEach(inp => {
        const id    = inp.dataset.id;
        const cant  = parseInt(inp.value) || 0;
        const precio = parseFloat(document.getElementById('precio-'+id).value) || 0;
        const sub   = cant * precio;
        const subEl = document.getElementById('sub-'+id);
        subEl.textContent = cant > 0 ? '$'+sub.toLocaleString('es-AR') : '—';
        if (cant > 0) { total += sub; items.push(`${cant} × ${inp.closest('tr').querySelector('td').textContent.trim()}`); }
    });
    document.getElementById('total-venta').textContent = '$'+total.toLocaleString('es-AR');
    const res = document.getElementById('resumen-items');
    res.innerHTML = items.length ? items.map(i => `<div>• ${i}</div>`).join('') : 'Agregá productos para ver el resumen.';
}
document.querySelectorAll('.cant-input, input[name^="precio"]').forEach(i => i.addEventListener('input', actualizarTotales));
actualizarTotales();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
