<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);
$u  = $db->prepare("SELECT * FROM usuarios WHERE id=? AND activo=1");
$u->execute([$id]); $u = $u->fetch();
if (!$u) { header('Location: /agua/usuarios/listado.php'); exit; }

$errores = []; $datos = $u;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'eliminar' && $id !== usuario_id()) {
        $db->prepare("UPDATE usuarios SET activo=0 WHERE id=?")->execute([$id]);
        header('Location: /agua/usuarios/listado.php'); exit;
    }
    $datos = [
        'nombre'  => trim($_POST['nombre'] ?? ''),
        'email'   => trim($_POST['email'] ?? ''),
        'password'=> $_POST['password'] ?? '',
        'rol'     => $_POST['rol'] ?? 'vendedor',
    ];
    if (!$datos['nombre']) $errores[] = 'El nombre es obligatorio.';
    if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) $errores[] = 'Email inválido.';

    if (empty($errores)) {
        if ($datos['password']) {
            $db->prepare("UPDATE usuarios SET nombre=?,email=?,password_hash=?,rol=? WHERE id=?")
               ->execute([$datos['nombre'],$datos['email'],password_hash($datos['password'],PASSWORD_DEFAULT),$datos['rol'],$id]);
        } else {
            $db->prepare("UPDATE usuarios SET nombre=?,email=?,rol=? WHERE id=?")
               ->execute([$datos['nombre'],$datos['email'],$datos['rol'],$id]);
        }
        header('Location: /agua/usuarios/listado.php?ok=1'); exit;
    }
}

$titulo_pagina = 'Editar usuario';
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
            <input type="text" name="nombre" class="form-control" value="<?= h($datos['nombre']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" value="<?= h($datos['email']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Nueva contraseña <small class="text-muted">(dejá vacío para no cambiar)</small></label>
            <input type="password" name="password" class="form-control" placeholder="••••••••">
        </div>
        <div class="mb-3">
            <label class="form-label">Rol</label>
            <select name="rol" class="form-select">
                <option value="admin"      <?= $datos['rol']==='admin'?'selected':'' ?>>Admin</option>
                <option value="vendedor"   <?= $datos['rol']==='vendedor'?'selected':'' ?>>Vendedor</option>
                <option value="repartidor" <?= $datos['rol']==='repartidor'?'selected':'' ?>>Repartidor</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="/agua/usuarios/listado.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
    <?php if ($id !== usuario_id()): ?>
    <hr>
    <form method="POST" onsubmit="return confirm('¿Eliminar este usuario?')">
        <input type="hidden" name="accion" value="eliminar">
        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-trash"></i> Eliminar usuario
        </button>
    </form>
    <?php endif; ?>
</div>
</div></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
