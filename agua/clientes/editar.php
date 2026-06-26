<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_rol('admin', 'vendedor');

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);
$cliente = $db->prepare("SELECT * FROM clientes WHERE id = ? AND activo = 1");
$cliente->execute([$id]);
$cliente = $cliente->fetch();
if (!$cliente) { header('Location: /agua/clientes/listado.php'); exit; }

$errores = [];
$datos   = $cliente;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'eliminar') {
        $db->prepare("UPDATE clientes SET activo = 0 WHERE id = ?")->execute([$id]);
        header('Location: /agua/clientes/listado.php?ok=eliminado'); exit;
    }
    $datos = [
        'nombre'    => trim($_POST['nombre'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'barrio'    => trim($_POST['barrio'] ?? ''),
        'telefono'  => trim($_POST['telefono'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'lat'       => $_POST['lat'] !== '' ? (float)$_POST['lat'] : null,
        'lng'       => $_POST['lng'] !== '' ? (float)$_POST['lng'] : null,
        'notas'     => trim($_POST['notas'] ?? ''),
    ];
    if (!$datos['nombre'])    $errores[] = 'El nombre es obligatorio.';
    if (!$datos['direccion']) $errores[] = 'La dirección es obligatoria.';

    if (empty($errores)) {
        $db->prepare("UPDATE clientes SET nombre=?,direccion=?,barrio=?,telefono=?,email=?,lat=?,lng=?,notas=? WHERE id=?")
           ->execute([$datos['nombre'],$datos['direccion'],$datos['barrio'],$datos['telefono'],
                      $datos['email'],$datos['lat'],$datos['lng'],$datos['notas'],$id]);
        header('Location: /agua/clientes/listado.php?ok=editado'); exit;
    }
}

$css_extra = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
$titulo_pagina = 'Editar cliente';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach($errores as $e) echo "<li>".h($e)."</li>"; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="form-card">
            <form method="POST" id="form-cliente">
                <h6 class="fw-semibold mb-3">Datos del cliente</h6>
                <div class="mb-3">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="nombre" class="form-control" value="<?= h($datos['nombre']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Dirección *</label>
                    <input type="text" name="direccion" id="inp-direccion" class="form-control" value="<?= h($datos['direccion']) ?>" required autocomplete="off">
                    <div id="sugerencias" class="list-group position-absolute" style="z-index:9999;width:calc(100% - 3rem)"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Barrio</label>
                    <input type="text" name="barrio" class="form-control" value="<?= h($datos['barrio'] ?? '') ?>">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="telefono" class="form-control" value="<?= h($datos['telefono'] ?? '') ?>">
                    </div>
                    <div class="col">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= h($datos['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Notas</label>
                    <textarea name="notas" class="form-control" rows="2"><?= h($datos['notas'] ?? '') ?></textarea>
                </div>
                <input type="hidden" name="lat" id="inp-lat" value="<?= h($datos['lat'] ?? '') ?>">
                <input type="hidden" name="lng" id="inp-lng" value="<?= h($datos['lng'] ?? '') ?>">
                <div id="geo-info" class="alert alert-info py-2 small mb-3" <?= $datos['lat'] ? '' : 'style="display:none"' ?>>
                    <i class="bi bi-geo-alt"></i> Ubicación fijada en el mapa
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    <a href="/agua/clientes/listado.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>

            <hr>
            <form method="POST" onsubmit="return confirm('¿Eliminar este cliente?')">
                <input type="hidden" name="accion" value="eliminar">
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-trash"></i> Eliminar cliente
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="form-card p-0 overflow-hidden">
            <div class="p-3 border-bottom">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-map"></i> Ubicación</h6>
                <small class="text-muted">Hacé clic en el mapa para cambiar la ubicación</small>
            </div>
            <div id="mapa"></div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const latInicial = <?= $datos['lat'] ?? 'null' ?>;
const lngInicial = <?= $datos['lng'] ?? 'null' ?>;
const centro = latInicial ? [latInicial, lngInicial] : [-34.6037, -58.3816];
const zoom   = latInicial ? 16 : 12;

const mapa = L.map('mapa').setView(centro, zoom);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '© OpenStreetMap'}).addTo(mapa);

let marcador = null;
const latInp = document.getElementById('inp-lat');
const lngInp = document.getElementById('inp-lng');
const geoInfo = document.getElementById('geo-info');

function fijarMarcador(lat, lng) {
    if (marcador) mapa.removeLayer(marcador);
    marcador = L.marker([lat, lng], {draggable: true}).addTo(mapa);
    latInp.value = lat; lngInp.value = lng;
    geoInfo.style.display = 'block';
    marcador.on('dragend', e => { latInp.value = e.target.getLatLng().lat; lngInp.value = e.target.getLatLng().lng; });
}

if (latInicial) fijarMarcador(latInicial, lngInicial);
mapa.on('click', e => fijarMarcador(e.latlng.lat, e.latlng.lng));

let timer;
document.getElementById('inp-direccion').addEventListener('input', function() {
    clearTimeout(timer);
    const q = this.value.trim();
    const sug = document.getElementById('sugerencias');
    if (q.length < 4) { sug.innerHTML = ''; return; }
    timer = setTimeout(() => {
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&limit=5&countrycodes=ar`)
            .then(r => r.json()).then(data => {
                sug.innerHTML = '';
                data.forEach(item => {
                    const a = document.createElement('a');
                    a.className = 'list-group-item list-group-item-action small';
                    a.href = '#'; a.textContent = item.display_name;
                    a.addEventListener('click', e => {
                        e.preventDefault();
                        document.getElementById('inp-direccion').value = item.display_name;
                        fijarMarcador(parseFloat(item.lat), parseFloat(item.lon));
                        mapa.setView([item.lat, item.lon], 16);
                        sug.innerHTML = '';
                    });
                    sug.appendChild(a);
                });
            });
    }, 500);
});
document.addEventListener('click', e => {
    if (!e.target.closest('#inp-direccion') && !e.target.closest('#sugerencias'))
        document.getElementById('sugerencias').innerHTML = '';
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
