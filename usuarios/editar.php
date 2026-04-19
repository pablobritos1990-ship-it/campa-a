<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();
verificar_rol(['admin']);

$db    = obtener_db();
$id    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

if (!$id) { header('Location: /usuarios/listado.php'); exit; }

$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$datos = $stmt->fetch();
if (!$datos) { header('Location: /usuarios/listado.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre   = trim($_POST['nombre']      ?? '');
    $nuevo_email    = trim($_POST['email']        ?? '');
    $nueva_password = $_POST['password']           ?? '';
    $nuevo_tel      = trim($_POST['telefono']     ?? '');
    $nuevo_rol      = trim($_POST['rol']           ?? 'militante');
    $nuevo_circuito = (int)($_POST['circuito_id'] ?? 0);

    if (!$nuevo_nombre || !$nuevo_email) {
        $error = 'Nombre y email son obligatorios.';
    } else {
        $existe = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $existe->execute([$nuevo_email, $id]);
        if ($existe->fetch()) {
            $error = 'Ese email ya lo usa otro usuario.';
        } else {
            if ($nueva_password) {
                if (strlen($nueva_password) < 6) {
                    $error = 'La contraseña debe tener al menos 6 caracteres.';
                } else {
                    $hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                    $db->prepare("UPDATE usuarios SET nombre=?, email=?, password_hash=?, telefono=?, rol=?, circuito_id=? WHERE id=?")
                       ->execute([$nuevo_nombre, $nuevo_email, $hash, $nuevo_tel ?: null, $nuevo_rol, $nuevo_circuito ?: null, $id]);
                }
            } else {
                $db->prepare("UPDATE usuarios SET nombre=?, email=?, telefono=?, rol=?, circuito_id=? WHERE id=?")
                   ->execute([$nuevo_nombre, $nuevo_email, $nuevo_tel ?: null, $nuevo_rol, $nuevo_circuito ?: null, $id]);
            }
            if (!$error) {
                header('Location: /usuarios/listado.php?ok=1');
                exit;
            }
        }
    }
    // Precargar para re-render
    $datos['nombre']      = $nuevo_nombre;
    $datos['email']       = $nuevo_email;
    $datos['telefono']    = $nuevo_tel;
    $datos['rol']         = $nuevo_rol;
    $datos['circuito_id'] = $nuevo_circuito;
}

$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();
$titulo_pagina = 'Editar usuario';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-gear"></i> Editar: <?= limpiar($datos['nombre']) ?></h4>
    <a href="/usuarios/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<input type="hidden" name="id" value="<?= $id ?>">
<div class="card shadow-sm" style="max-width:600px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" value="<?= limpiar($datos['nombre']) ?>" required></div>
            <div class="col-sm-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= limpiar($datos['email']) ?>" required></div>
            <div class="col-sm-6">
                <label class="form-label">Nueva contraseña</label>
                <input type="password" name="password" class="form-control" placeholder="Dejá vacío para no cambiar">
                <small class="text-muted">Mínimo 6 caracteres si querés cambiarla.</small>
            </div>
            <div class="col-sm-6"><label class="form-label">Teléfono</label><input type="tel" name="telefono" class="form-control" value="<?= limpiar($datos['telefono'] ?? '') ?>"></div>
            <div class="col-sm-6">
                <label class="form-label">Rol</label>
                <select name="rol" class="form-select">
                    <?php foreach (['admin'=>'Admin','referente'=>'Referente','militante'=>'Militante'] as $v=>$t): ?>
                    <option value="<?= $v ?>" <?= $datos['rol'] === $v ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Circuito</label>
                <select name="circuito_id" class="form-select">
                    <option value="">-- Sin asignar --</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $datos['circuito_id'] == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar cambios</button>
        <a href="/usuarios/listado.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</div>
</form>

<?php include '../includes/footer.php'; ?>
