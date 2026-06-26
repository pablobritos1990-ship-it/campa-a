<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);
$costo = $db->prepare("SELECT * FROM costos WHERE id = ? AND activo = 1");
$costo->execute([$id]);
$costo = $costo->fetch();
if (!$costo) { header('Location: /agua/costos/resumen.php'); exit; }

$productos = $db->query("SELECT * FROM productos WHERE activo=1 ORDER BY litros")->fetchAll();
$errores = [];
$datos   = $costo;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'eliminar') {
        $db->prepare("UPDATE costos SET activo=0 WHERE id=?")->execute([$id]);
        header('Location: /agua/costos/resumen.php'); exit;
    }
    $datos = [
        'nombre'     => trim($_POST['nombre'] ?? ''),
        'tipo'       => $_POST['tipo'] ?? 'variable',
        'categoria'  => $_POST['categoria'] ?? 'insumo',
        'monto'      => $_POST['monto'] ?? '',
        'unidad'     => trim($_POST['unidad'] ?? ''),
        'producto_id'=> $_POST['producto_id'] !== '' ? (int)$_POST['producto_id'] : null,
    ];
    if (!$datos['nombre'])             $errores[] = 'El nombre es obligatorio.';
    if (!is_numeric($datos['monto']))  $errores[] = 'El monto debe ser un número.';

    if (empty($errores)) {
        $db->prepare("UPDATE costos SET nombre=?,tipo=?,categoria=?,monto=?,unidad=?,producto_id=? WHERE id=?")
           ->execute([$datos['nombre'],$datos['tipo'],$datos['categoria'],(float)$datos['monto'],
                      $datos['unidad']?:null,$datos['producto_id'],$id]);
        header('Location: /agua/costos/resumen.php?ok=1'); exit;
    }
}

$titulo_pagina = 'Editar costo';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="form-card">
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nombre *</label>
            <input type="text" name="nombre" class="form-control" value="<?= h($datos['nombre']) ?>" required>
        </div>
        <div class="row g-3 mb-3">
            <div class="col">
                <label class="form-label">Tipo</label>
                <select name="tipo" class="form-select">
                    <option value="variable" <?= $datos['tipo']==='variable'?'selected':'' ?>>Variable</option>
                    <option value="fijo"     <?= $datos['tipo']==='fijo'?'selected':'' ?>>Fijo</option>
                </select>
            </div>
            <div class="col">
                <label class="form-label">Categoría</label>
                <select name="categoria" class="form-select">
                    <option value="insumo"    <?= $datos['categoria']==='insumo'?'selected':'' ?>>Insumo</option>
                    <option value="mano_obra" <?= $datos['categoria']==='mano_obra'?'selected':'' ?>>Mano de obra</option>
                    <option value="servicio"  <?= $datos['categoria']==='servicio'?'selected':'' ?>>Servicio</option>
                    <option value="otro"      <?= $datos['categoria']==='otro'?'selected':'' ?>>Otro</option>
                </select>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Aplica a producto</label>
            <select name="producto_id" class="form-select">
                <option value="">General</option>
                <?php foreach ($productos as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $datos['producto_id']==$p['id']?'selected':'' ?>>
                    <?= h($p['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row g-3 mb-3">
            <div class="col">
                <label class="form-label">Monto ($) *</label>
                <input type="number" name="monto" class="form-control" step="0.01" min="0" value="<?= h($datos['monto']) ?>" required>
            </div>
            <div class="col">
                <label class="form-label">Unidad</label>
                <input type="text" name="unidad" class="form-control" value="<?= h($datos['unidad'] ?? '') ?>">
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
            <a href="/agua/costos/resumen.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
    <hr>
    <form method="POST" onsubmit="return confirm('¿Eliminar este costo?')">
        <input type="hidden" name="accion" value="eliminar">
        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-trash"></i> Eliminar costo
        </button>
    </form>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
