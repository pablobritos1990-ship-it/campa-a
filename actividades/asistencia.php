<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$cid = circuito_id();
$id  = (int)($_GET['id'] ?? 0);

if (!$id) { header('Location: /actividades/listado.php'); exit; }

$stmt = $db->prepare("SELECT a.*, ci.nombre AS circuito_nombre FROM actividades a LEFT JOIN circuitos ci ON ci.id = a.circuito_id WHERE a.id = ?");
$stmt->execute([$id]);
$actividad = $stmt->fetch();
if (!$actividad) { header('Location: /actividades/listado.php'); exit; }

if (es_referente() && $cid && $actividad['circuito_id'] != $cid) {
    header('Location: /actividades/listado.php'); exit;
}

$msg = '';

// Registrar asistencia de contacto existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_contacto'])) {
    $contacto_id = (int)($_POST['contacto_id'] ?? 0);
    if ($contacto_id) {
        // Evitar duplicado
        $dup = $db->prepare("SELECT id FROM asistencia_actividades WHERE actividad_id = ? AND contacto_id = ?");
        $dup->execute([$id, $contacto_id]);
        if (!$dup->fetch()) {
            $db->prepare("INSERT INTO asistencia_actividades (actividad_id, contacto_id) VALUES (?,?)")
               ->execute([$id, $contacto_id]);
            $msg = alerta('success', 'Contacto agregado a la asistencia.');
        } else {
            $msg = alerta('warning', 'El contacto ya está registrado.');
        }
    }
}

// Registrar asistente externo (no en la base)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_externo'])) {
    $nombre_ext = trim($_POST['nombre_externo'] ?? '');
    $tel_ext    = trim($_POST['telefono_externo'] ?? '');
    if ($nombre_ext) {
        $db->prepare("INSERT INTO asistencia_actividades (actividad_id, nombre_externo, telefono_externo) VALUES (?,?,?)")
           ->execute([$id, $nombre_ext, $tel_ext ?: null]);
        $msg = alerta('success', 'Asistente externo registrado.');
    } else {
        $msg = alerta('danger', 'El nombre es obligatorio.');
    }
}

// Eliminar asistente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_asistente'])) {
    $asist_id = (int)($_POST['asistente_id'] ?? 0);
    if ($asist_id) {
        $db->prepare("DELETE FROM asistencia_actividades WHERE id = ? AND actividad_id = ?")->execute([$asist_id, $id]);
        $msg = alerta('info', 'Asistente eliminado.');
    }
}

// Lista actual de asistentes
$stmt = $db->prepare("
    SELECT aa.*, c.nombre AS cont_nombre, c.apellido AS cont_apellido, c.telefono_movil AS cont_tel
    FROM asistencia_actividades aa
    LEFT JOIN contactos c ON c.id = aa.contacto_id
    WHERE aa.actividad_id = ?
    ORDER BY aa.id
");
$stmt->execute([$id]);
$asistentes = $stmt->fetchAll();

// Contactos disponibles para buscar (para el autocomplete/select)
$sql_cont = "SELECT id, nombre, apellido, telefono_movil FROM contactos";
$cont_params = [];
if (es_referente() && $cid) {
    $sql_cont .= " WHERE circuito_id = ?";
    $cont_params[] = $cid;
}
$sql_cont .= " ORDER BY apellido, nombre";
$contactos = $db->prepare($sql_cont);
$contactos->execute($cont_params);
$contactos = $contactos->fetchAll();

$titulo_pagina = 'Asistencia: ' . $actividad['nombre'];
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-people"></i> Asistencia</h4>
        <small class="text-muted">
            <?= limpiar($actividad['nombre']) ?>
            &nbsp;|&nbsp; <?= formato_fecha($actividad['fecha_inicio']) ?>
            &nbsp;|&nbsp; <?= limpiar($actividad['lugar'] ?? '-') ?>
        </small>
    </div>
    <a href="/actividades/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?= $msg ?>

<div class="row g-3">
    <!-- Agregar contacto existente -->
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header py-2"><i class="bi bi-person-check"></i> Agregar contacto de la base</div>
            <div class="card-body">
                <form method="POST">
                    <div class="input-group">
                        <select name="contacto_id" class="form-select">
                            <option value="">Seleccioná un contacto...</option>
                            <?php foreach ($contactos as $cont): ?>
                            <option value="<?= $cont['id'] ?>"><?= limpiar($cont['apellido'] . ', ' . $cont['nombre']) ?> — <?= limpiar($cont['telefono_movil'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="agregar_contacto" class="btn btn-primary">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Asistente externo -->
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header py-2"><i class="bi bi-person-plus"></i> Agregar asistente externo</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-2">
                        <div class="col-7">
                            <input type="text" name="nombre_externo" class="form-control form-control-sm"
                                   placeholder="Nombre completo" required>
                        </div>
                        <div class="col-5">
                            <input type="tel" name="telefono_externo" class="form-control form-control-sm"
                                   placeholder="Teléfono">
                        </div>
                        <div class="col-12">
                            <button type="submit" name="agregar_externo" class="btn btn-sm btn-success w-100">
                                <i class="bi bi-plus-lg"></i> Agregar externo
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Lista de asistentes -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header py-2">
                <i class="bi bi-list-check"></i> Lista de asistentes (<?= count($asistentes) ?>)
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-dark">
                        <tr><th>Nombre</th><th>Teléfono</th><th>Tipo</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($asistentes)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin asistentes registrados</td></tr>
                    <?php else: ?>
                        <?php foreach ($asistentes as $a): ?>
                        <tr>
                            <td>
                                <?php if ($a['contacto_id']): ?>
                                    <a href="/contactos/ver.php?id=<?= $a['contacto_id'] ?>">
                                        <?= limpiar($a['cont_apellido'] . ', ' . $a['cont_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <?= limpiar($a['nombre_externo']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= limpiar($a['cont_tel'] ?? $a['telefono_externo'] ?? '-') ?></td>
                            <td>
                                <?php if ($a['contacto_id']): ?>
                                    <span class="badge bg-primary">Base</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Externo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="asistente_id" value="<?= $a['id'] ?>">
                                    <button type="submit" name="eliminar_asistente"
                                            class="btn btn-sm btn-outline-danger py-0"
                                            onclick="return confirm('¿Eliminar de la lista?')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
