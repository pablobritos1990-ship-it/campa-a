<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();
verificar_rol(['admin', 'referente']);

$db    = obtener_db();
$id    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

if (!$id) { header('Location: /circuitos/listado.php'); exit; }

$stmt = $db->prepare("SELECT * FROM circuitos WHERE id = ?");
$stmt->execute([$id]);
$datos = $stmt->fetch();
if (!$datos) { header('Location: /circuitos/listado.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'id'                 => $id,
        'nombre'             => trim($_POST['nombre']             ?? ''),
        'descripcion'        => trim($_POST['descripcion']        ?? ''),
        'lat'                => trim($_POST['lat']                ?? ''),
        'lng'                => trim($_POST['lng']                ?? ''),
        'referente_nombre'   => trim($_POST['referente_nombre']   ?? ''),
        'referente_telefono' => trim($_POST['referente_telefono'] ?? ''),
        'referente_email'    => trim($_POST['referente_email']    ?? ''),
        'meta_votos'         => (int)($_POST['meta_votos']        ?? 0),
    ];
    if (!$datos['nombre']) {
        $error = 'El nombre es obligatorio.';
    } else {
        $db->prepare("
            UPDATE circuitos SET nombre=?, descripcion=?, lat=?, lng=?,
                referente_nombre=?, referente_telefono=?, referente_email=?, meta_votos=?
            WHERE id=?
        ")->execute([
            $datos['nombre'], $datos['descripcion'] ?: null,
            $datos['lat'] ?: null, $datos['lng'] ?: null,
            $datos['referente_nombre'] ?: null, $datos['referente_telefono'] ?: null,
            $datos['referente_email'] ?: null, $datos['meta_votos'],
            $id,
        ]);
        header('Location: /circuitos/listado.php?ok=1');
        exit;
    }
}

$titulo_pagina   = 'Editar circuito';
$incluir_leaflet = true;
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Editar: <?= limpiar($datos['nombre']) ?></h4>
    <a href="/circuitos/listado.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<input type="hidden" name="id" value="<?= $id ?>">
<div class="card shadow-sm" style="max-width:700px">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12"><label class="form-label">Nombre <span class="text-danger">*</span></label><input type="text" name="nombre" class="form-control" value="<?= limpiar($datos['nombre']) ?>" required></div>
            <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control" rows="2"><?= limpiar($datos['descripcion'] ?? '') ?></textarea></div>
            <div class="col-sm-6"><label class="form-label">Referente</label><input type="text" name="referente_nombre" class="form-control" value="<?= limpiar($datos['referente_nombre'] ?? '') ?>"></div>
            <div class="col-sm-6"><label class="form-label">Teléfono</label><input type="tel" name="referente_telefono" class="form-control" value="<?= limpiar($datos['referente_telefono'] ?? '') ?>"></div>
            <div class="col-sm-6"><label class="form-label">Email</label><input type="email" name="referente_email" class="form-control" value="<?= limpiar($datos['referente_email'] ?? '') ?>"></div>
            <div class="col-sm-6"><label class="form-label">Meta de votos</label><input type="number" name="meta_votos" class="form-control" value="<?= (int)($datos['meta_votos'] ?? 0) ?>" min="0"></div>
            <div class="col-12">
                <label class="form-label">Ubicación en mapa</label>
                <div id="mapa-circuito" style="height:280px;border-radius:8px;border:1px solid #dee2e6"></div>
                <div class="row g-2 mt-1">
                    <div class="col-6"><input type="number" name="lat" id="lat" class="form-control form-control-sm" step="any" placeholder="Latitud" value="<?= limpiar($datos['lat'] ?? '') ?>"></div>
                    <div class="col-6"><input type="number" name="lng" id="lng" class="form-control form-control-sm" step="any" placeholder="Longitud" value="<?= limpiar($datos['lng'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar cambios</button>
        <a href="/circuitos/listado.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</div>
</form>

<?php
$lat_init = $datos['lat'] ?? -34.6037;
$lng_init = $datos['lng'] ?? -58.3816;
$script_extra = <<<JS
var mapa = L.map('mapa-circuito').setView([$lat_init, $lng_init], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap'}).addTo(mapa);
var marcador = $lat_init && $lng_init
    ? L.marker([$lat_init, $lng_init]).addTo(mapa)
    : null;
mapa.on('click', function(e) {
    if (marcador) mapa.removeLayer(marcador);
    marcador = L.marker(e.latlng).addTo(mapa);
    document.getElementById('lat').value = e.latlng.lat.toFixed(6);
    document.getElementById('lng').value = e.latlng.lng.toFixed(6);
});
JS;
include '../includes/footer.php'; ?>
