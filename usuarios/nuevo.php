<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();
verificar_rol(['admin']);

$db    = obtener_db();
$error = '';
$datos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'      => trim($_POST['nombre']      ?? ''),
        'email'       => trim($_POST['email']       ?? ''),
        'password'    => $_POST['password']          ?? '',
        'telefono'    => trim($_POST['telefono']     ?? ''),
        'rol'         => trim($_POST['rol']          ?? 'militante'),
        'circuito_id' => (int)($_POST['circuito_id'] ?? 0),
    ];
    if (!$datos['nombre'] || !$datos['email'] || !$datos['password']) {
        $error = 'Nombre, email y contraseña son obligatorios.';
    } elseif (strlen($datos['password']) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $existe = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $existe->execute([$datos['email']]);
        if ($existe->fetch()) {
            $error = 'Ya existe un usuario con ese email.';
        } else {
            $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $db->prepare("
                INSERT INTO usuarios (nombre, email, password_hash, telefono, rol, circuito_id)
                VALUES (?,?,?,?,?,?)
            ")->execute([
                $datos['nombre'], $datos['email'], $hash,
                $datos['telefono'] ?: null,
                $datos['rol'],
                $datos['circuito_id'] ?: null,
            ]);
            header('Location: /usuarios/listado.php?ok=1');
            exit;
        }
    }
}

$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();
$titulo_pagina = 'Nuevo usuario';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-plus"></i> Nuevo usuario</h4>
    <a href="/usuarios/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<div class="card shadow-sm" style="max-width:600px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label">Nombre <span class="text-danger">*</span></label><input type="text" name="nombre" class="form-control" value="<?= limpiar($datos['nombre'] ?? '') ?>" required></div>
            <div class="col-sm-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="<?= limpiar($datos['email'] ?? '') ?>" required></div>
            <div class="col-sm-6"><label class="form-label">Contraseña <span class="text-danger">*</span></label><input type="password" name="password" class="form-control" required minlength="6"></div>
            <div class="col-sm-6"><label class="form-label">Teléfono</label><input type="tel" name="telefono" class="form-control" value="<?= limpiar($datos['telefono'] ?? '') ?>"></div>
            <div class="col-sm-6">
                <label class="form-label">Rol</label>
                <select name="rol" class="form-select">
                    <?php foreach (['admin'=>'Admin','referente'=>'Referente','militante'=>'Militante'] as $v=>$t): ?>
                    <option value="<?= $v ?>" <?= ($datos['rol'] ?? 'militante') === $v ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Circuito asignado</label>
                <select name="circuito_id" class="form-select">
                    <option value="">-- Sin asignar --</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= ($datos['circuito_id'] ?? 0) == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Crear usuario</button>
        <a href="/usuarios/listado.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</div>
</form>

<?php include '../includes/footer.php'; ?>
