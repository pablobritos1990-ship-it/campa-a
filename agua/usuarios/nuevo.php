<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin');

$db = obtener_db();
$errores = [];
$datos = ['nombre'=>'','email'=>'','rol'=>'vendedor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'  => trim($_POST['nombre'] ?? ''),
        'email'   => trim($_POST['email'] ?? ''),
        'password'=> $_POST['password'] ?? '',
        'rol'     => $_POST['rol'] ?? 'vendedor',
    ];
    if (!$datos['nombre'])        $errores[] = 'El nombre es obligatorio.';
    if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) $errores[] = 'Email inválido.';
    if (strlen($datos['password']) < 6) $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    if (!in_array($datos['rol'], ['admin','vendedor','repartidor'])) $errores[] = 'Rol inválido.';

    if (empty($errores)) {
        try {
            $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?,?,?,?)")
               ->execute([$datos['nombre'], $datos['email'], password_hash($datos['password'], PASSWORD_DEFAULT), $datos['rol']]);
            header('Location: /agua/usuarios/listado.php?ok=1'); exit;
        } catch (Exception $e) {
            $errores[] = 'El email ya está en uso.';
        }
    }
}

$titulo_pagina = 'Nuevo usuario';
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
            <label class="form-label">Contraseña *</label>
            <input type="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres">
        </div>
        <div class="mb-3">
            <label class="form-label">Rol</label>
            <select name="rol" class="form-select">
                <option value="admin"       <?= $datos['rol']==='admin'?'selected':'' ?>>Admin</option>
                <option value="vendedor"    <?= $datos['rol']==='vendedor'?'selected':'' ?>>Vendedor</option>
                <option value="repartidor"  <?= $datos['rol']==='repartidor'?'selected':'' ?>>Repartidor</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Crear usuario</button>
            <a href="/agua/usuarios/listado.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
