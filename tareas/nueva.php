<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db    = obtener_db();
$uid   = usuario_id();
$error = '';
$datos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'descripcion'  => trim($_POST['descripcion']   ?? ''),
        'fecha_limite' => trim($_POST['fecha_limite']  ?? ''),
        'asignada_a'   => (int)($_POST['asignada_a']   ?? $uid),
        'contacto_id'  => (int)($_POST['contacto_id']  ?? 0),
        'actividad_id' => (int)($_POST['actividad_id'] ?? 0),
        'estado'       => trim($_POST['estado']        ?? 'pendiente'),
    ];
    if (!$datos['descripcion']) {
        $error = 'La descripción es obligatoria.';
    } else {
        $db->prepare("
            INSERT INTO tareas (descripcion, fecha_limite, asignada_a, contacto_id, actividad_id, estado, creado_por)
            VALUES (?,?,?,?,?,?,?)
        ")->execute([
            $datos['descripcion'],
            $datos['fecha_limite'] ?: null,
            $datos['asignada_a'] ?: null,
            $datos['contacto_id'] ?: null,
            $datos['actividad_id'] ?: null,
            $datos['estado'],
            $uid,
        ]);
        header('Location: /tareas/listado.php?ok=1');
        exit;
    }
}

$usuarios    = $db->query("SELECT id, nombre FROM usuarios WHERE activo = 1 ORDER BY nombre")->fetchAll();
$contactos   = $db->query("SELECT id, nombre, apellido FROM contactos ORDER BY apellido, nombre")->fetchAll();
$actividades = $db->query("SELECT id, nombre FROM actividades WHERE estado != 'cancelada' ORDER BY fecha_inicio DESC")->fetchAll();
$titulo_pagina = 'Nueva tarea';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-plus-square"></i> Nueva tarea</h4>
    <a href="/tareas/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<div class="card shadow-sm" style="max-width:700px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Descripción <span class="text-danger">*</span></label>
                <textarea name="descripcion" class="form-control" rows="3" required><?= limpiar($datos['descripcion'] ?? '') ?></textarea>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Asignada a</label>
                <select name="asignada_a" class="form-select">
                    <?php foreach ($usuarios as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= ($datos['asignada_a'] ?? $uid) == $u['id'] ? 'selected' : '' ?>><?= limpiar($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Fecha límite</label>
                <input type="date" name="fecha_limite" class="form-control" value="<?= limpiar($datos['fecha_limite'] ?? '') ?>">
            </div>
            <div class="col-sm-6">
                <label class="form-label">Estado</label>
                <select name="estado" class="form-select">
                    <?php foreach (['pendiente','en_curso','completada','cancelada'] as $e): ?>
                    <option value="<?= $e ?>" <?= ($datos['estado'] ?? 'pendiente') === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Contacto relacionado</label>
                <select name="contacto_id" class="form-select">
                    <option value="">-- Ninguno --</option>
                    <?php foreach ($contactos as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($datos['contacto_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= limpiar($c['apellido'] . ', ' . $c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Actividad relacionada</label>
                <select name="actividad_id" class="form-select">
                    <option value="">-- Ninguna --</option>
                    <?php foreach ($actividades as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= ($datos['actividad_id'] ?? 0) == $a['id'] ? 'selected' : '' ?>><?= limpiar($a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Crear tarea</button>
        <a href="/tareas/listado.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</div>
</form>

<?php include '../includes/footer.php'; ?>
