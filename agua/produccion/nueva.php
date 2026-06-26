<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db        = obtener_db();
$productos = $db->query("SELECT * FROM productos WHERE activo=1 ORDER BY litros")->fetchAll();
$errores   = [];
$datos     = ['producto_id'=>'','cantidad'=>'','fecha'=>date('Y-m-d'),'observaciones'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'producto_id'  => (int)($_POST['producto_id'] ?? 0),
        'cantidad'     => (int)($_POST['cantidad'] ?? 0),
        'fecha'        => $_POST['fecha'] ?? date('Y-m-d'),
        'observaciones'=> trim($_POST['observaciones'] ?? ''),
    ];
    if (!$datos['producto_id']) $errores[] = 'Seleccioná un producto.';
    if ($datos['cantidad'] < 1) $errores[] = 'La cantidad debe ser mayor a 0.';

    if (empty($errores)) {
        $db->prepare("INSERT INTO produccion (fecha, producto_id, cantidad, observaciones, usuario_id) VALUES (?,?,?,?,?)")
           ->execute([$datos['fecha'], $datos['producto_id'], $datos['cantidad'], $datos['observaciones'], usuario_id()]);
        actualizar_stock($db, $datos['producto_id'], $datos['cantidad']);
        header('Location: /agua/produccion/stock.php?ok=prod'); exit;
    }
}

$titulo_pagina = 'Registrar producción';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-lg-5">
<div class="form-card">
    <h6 class="fw-semibold mb-3">Registrar lote de producción</h6>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Producto *</label>
            <select name="producto_id" class="form-select" required>
                <option value="">Seleccioná...</option>
                <?php foreach ($productos as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $datos['producto_id']==$p['id']?'selected':'' ?>>
                    <?= h($p['nombre']) ?> (<?= $p['litros'] ?>L)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Cantidad producida *</label>
            <input type="number" name="cantidad" class="form-control" min="1" value="<?= h($datos['cantidad']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Fecha</label>
            <input type="date" name="fecha" class="form-control" value="<?= h($datos['fecha']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="2"><?= h($datos['observaciones']) ?></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Registrar</button>
            <a href="/agua/produccion/stock.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
