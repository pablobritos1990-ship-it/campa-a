<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$errores = [];
$datos = ['nombre'=>'','litros'=>'','precio_venta'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'      => trim($_POST['nombre'] ?? ''),
        'litros'      => (int)($_POST['litros'] ?? 0),
        'precio_venta'=> (float)($_POST['precio_venta'] ?? 0),
    ];
    if (!$datos['nombre'])         $errores[] = 'El nombre es obligatorio.';
    if ($datos['litros'] < 1)      $errores[] = 'Los litros deben ser mayores a 0.';
    if ($datos['precio_venta'] < 0) $errores[] = 'El precio no puede ser negativo.';

    if (empty($errores)) {
        $db->prepare("INSERT INTO productos (nombre, litros, precio_venta) VALUES (?,?,?)")
           ->execute([$datos['nombre'], $datos['litros'], $datos['precio_venta']]);
        $pid = $db->lastInsertId();
        $db->prepare("INSERT INTO stock (producto_id, cantidad) VALUES (?,0)")->execute([$pid]);
        header('Location: /agua/productos/listado.php?ok=1'); exit;
    }
}

$titulo_pagina = 'Nuevo producto';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<div class="row justify-content-center"><div class="col-lg-5">
<div class="form-card">
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nombre *</label>
            <input type="text" name="nombre" class="form-control" value="<?= h($datos['nombre']) ?>" placeholder="Ej: Bidón 20 litros">
        </div>
        <div class="mb-3">
            <label class="form-label">Litros *</label>
            <input type="number" name="litros" class="form-control" min="1" value="<?= h($datos['litros']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Precio de venta ($)</label>
            <input type="number" name="precio_venta" class="form-control" step="0.01" min="0" value="<?= h($datos['precio_venta']) ?>">
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="/agua/productos/listado.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
