<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db    = obtener_db();
$uid   = usuario_id();
$cid   = circuito_id();
$id    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

if (!$id) { header('Location: /actividades/listado.php'); exit; }

$stmt = $db->prepare("SELECT * FROM actividades WHERE id = ?");
$stmt->execute([$id]);
$datos = $stmt->fetch();
if (!$datos) { header('Location: /actividades/listado.php'); exit; }

// Referente solo edita actividades de su circuito
if (es_referente() && $cid && $datos['circuito_id'] != $cid) {
    header('Location: /actividades/listado.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'id'            => $id,
        'nombre'        => trim($_POST['nombre']        ?? ''),
        'fecha_inicio'  => trim($_POST['fecha_inicio']  ?? ''),
        'fecha_fin'     => trim($_POST['fecha_fin']     ?? ''),
        'lugar'         => trim($_POST['lugar']         ?? ''),
        'tipo'          => trim($_POST['tipo']          ?? ''),
        'responsable_id'=> (int)($_POST['responsable_id'] ?? $uid),
        'descripcion'   => trim($_POST['descripcion']   ?? ''),
        'estado'        => trim($_POST['estado']        ?? 'planificada'),
        'circuito_id'   => (int)($_POST['circuito_id'] ?? ($cid ?? 0)),
    ];
    if (!$datos['nombre'] || !$datos['fecha_inicio']) {
        $error = 'Nombre y fecha de inicio son obligatorios.';
    } else {
        $db->prepare("
            UPDATE actividades SET
                nombre=?, fecha_inicio=?, fecha_fin=?, lugar=?, tipo=?,
                responsable_id=?, descripcion=?, estado=?, circuito_id=?
            WHERE id=?
        ")->execute([
            $datos['nombre'], $datos['fecha_inicio'], $datos['fecha_fin'] ?: null,
            $datos['lugar'] ?: null, $datos['tipo'] ?: null,
            $datos['responsable_id'] ?: null, $datos['descripcion'] ?: null,
            $datos['estado'], $datos['circuito_id'] ?: null, $id,
        ]);
        header('Location: /actividades/listado.php?ok=1');
        exit;
    }
}

$usuarios  = $db->query("SELECT id, nombre, rol FROM usuarios WHERE activo = 1 ORDER BY nombre")->fetchAll();
$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();
$titulo_pagina = 'Editar actividad';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Editar: <?= limpiar($datos['nombre']) ?></h4>
    <a href="/actividades/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<input type="hidden" name="id" value="<?= $id ?>">
<div class="card shadow-sm" style="max-width:700px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12"><label class="form-label">Nombre <span class="text-danger">*</span></label><input type="text" name="nombre" class="form-control" value="<?= limpiar($datos['nombre']) ?>" required></div>
            <div class="col-sm-4">
                <label class="form-label">Tipo</label>
                <select name="tipo" class="form-select">
                    <option value="">-- Sin tipo --</option>
                    <?php foreach (['volanteada','reunion','mitin','taller','puerta_a_puerta'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($datos['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$t)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label class="form-label">Estado</label>
                <select name="estado" class="form-select">
                    <?php foreach (['planificada','en_curso','realizada','cancelada'] as $e): ?>
                    <option value="<?= $e ?>" <?= $datos['estado'] === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label class="form-label">Circuito</label>
                <select name="circuito_id" class="form-select" <?= (!es_admin() && $cid) ? 'disabled' : '' ?>>
                    <option value="">-- Sin circuito --</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $datos['circuito_id'] == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!es_admin() && $cid): ?><input type="hidden" name="circuito_id" value="<?= $cid ?>"><?php endif; ?>
            </div>
            <div class="col-sm-6"><label class="form-label">Fecha inicio</label><input type="date" name="fecha_inicio" class="form-control" value="<?= limpiar($datos['fecha_inicio']) ?>"></div>
            <div class="col-sm-6"><label class="form-label">Fecha fin</label><input type="date" name="fecha_fin" class="form-control" value="<?= limpiar($datos['fecha_fin'] ?? '') ?>"></div>
            <div class="col-sm-6"><label class="form-label">Lugar</label><input type="text" name="lugar" class="form-control" value="<?= limpiar($datos['lugar'] ?? '') ?>"></div>
            <div class="col-sm-6">
                <label class="form-label">Responsable</label>
                <select name="responsable_id" class="form-select">
                    <?php foreach ($usuarios as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $datos['responsable_id'] == $u['id'] ? 'selected' : '' ?>><?= limpiar($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control" rows="3"><?= limpiar($datos['descripcion'] ?? '') ?></textarea></div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar cambios</button>
        <a href="/actividades/listado.php" class="btn btn-outline-secondary">Cancelar</a>
        <a href="/actividades/asistencia.php?id=<?= $id ?>" class="btn btn-outline-info ms-auto">
            <i class="bi bi-people"></i> Ver asistencia
        </a>
    </div>
</div>
</form>

<?php include '../includes/footer.php'; ?>
