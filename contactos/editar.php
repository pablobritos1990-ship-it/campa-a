<?php
// Editar contacto existente — misma lógica que nuevo.php pero precarga datos
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if (!$id) { header('Location: /contactos/listado.php'); exit; }

// Cargar contacto y verificar permisos
$stmt = $db->prepare("SELECT * FROM contactos WHERE id = ?");
$stmt->execute([$id]);
$contacto = $stmt->fetch();
if (!$contacto) { header('Location: /contactos/listado.php'); exit; }

// Referente solo puede editar su circuito; militante solo el suyo
if ($rol === 'referente' && $cid && $contacto['circuito_id'] != $cid) {
    header('Location: /contactos/listado.php'); exit;
}
if ($rol === 'militante' && $contacto['creado_por'] != $uid) {
    header('Location: /contactos/listado.php'); exit;
}

$error = '';
$datos = $contacto; // Precargar con datos existentes

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'                  => trim($_POST['nombre']   ?? ''),
        'apellido'                => trim($_POST['apellido'] ?? ''),
        'dni'                     => trim($_POST['dni']      ?? ''),
        'fecha_nacimiento'        => trim($_POST['fecha_nacimiento'] ?? ''),
        'telefono_movil'          => trim($_POST['telefono_movil']   ?? ''),
        'telefono_fijo'           => trim($_POST['telefono_fijo']    ?? ''),
        'email'                   => trim($_POST['email']    ?? ''),
        'whatsapp'                => trim($_POST['whatsapp'] ?? ''),
        'facebook'                => trim($_POST['facebook'] ?? ''),
        'calle'                   => trim($_POST['calle']    ?? ''),
        'numero'                  => trim($_POST['numero']   ?? ''),
        'barrio'                  => trim($_POST['barrio']   ?? ''),
        'localidad'               => trim($_POST['localidad']       ?? ''),
        'codigo_postal'           => trim($_POST['codigo_postal']   ?? ''),
        'lat'                     => trim($_POST['lat']      ?? ''),
        'lng'                     => trim($_POST['lng']      ?? ''),
        'intencion_voto'          => trim($_POST['intencion_voto']  ?? 'no_responde'),
        'votaria_a'               => trim($_POST['votaria_a']       ?? ''),
        'motivo_voto'             => trim($_POST['motivo_voto']     ?? ''),
        'nivel_apoyo'             => (int)($_POST['nivel_apoyo']    ?? 3),
        'es_referente'            => isset($_POST['es_referente'])  ? 1 : 0,
        'referente_de'            => trim($_POST['referente_de']    ?? ''),
        'asiste_reuniones'        => isset($_POST['asiste_reuniones']) ? 1 : 0,
        'frecuencia_reuniones'    => trim($_POST['frecuencia_reuniones'] ?? ''),
        'medio_contacto_preferido'=> trim($_POST['medio_contacto_preferido'] ?? ''),
        'observaciones'           => trim($_POST['observaciones']   ?? ''),
        'compromiso_voto'         => isset($_POST['compromiso_voto']) ? 1 : 0,
        'fecha_compromiso'        => trim($_POST['fecha_compromiso'] ?? ''),
        'donacion'                => isset($_POST['donacion']) ? 1 : 0,
        'tipo_donacion'           => trim($_POST['tipo_donacion']   ?? ''),
        'circuito_id'             => (int)($_POST['circuito_id']    ?? ($cid ?? 0)),
    ];

    if (!$datos['nombre'] || !$datos['apellido']) {
        $error = 'Nombre y apellido son obligatorios.';
    } else {
        $stmt = $db->prepare("
            UPDATE contactos SET
                nombre=?, apellido=?, dni=?, fecha_nacimiento=?,
                telefono_movil=?, telefono_fijo=?, email=?, whatsapp=?, facebook=?,
                calle=?, numero=?, barrio=?, localidad=?, codigo_postal=?, lat=?, lng=?,
                intencion_voto=?, votaria_a=?, motivo_voto=?, nivel_apoyo=?,
                es_referente=?, referente_de=?, asiste_reuniones=?, frecuencia_reuniones=?,
                medio_contacto_preferido=?, observaciones=?,
                compromiso_voto=?, fecha_compromiso=?, donacion=?, tipo_donacion=?,
                circuito_id=?, updated_at=datetime('now','localtime')
            WHERE id=?
        ");
        $stmt->execute([
            $datos['nombre'],            $datos['apellido'],
            $datos['dni'] ?: null,       $datos['fecha_nacimiento'] ?: null,
            $datos['telefono_movil'] ?: null, $datos['telefono_fijo'] ?: null,
            $datos['email'] ?: null,     $datos['whatsapp'] ?: null,
            $datos['facebook'] ?: null,  $datos['calle'] ?: null,
            $datos['numero'] ?: null,    $datos['barrio'] ?: null,
            $datos['localidad'] ?: null, $datos['codigo_postal'] ?: null,
            $datos['lat'] ?: null,       $datos['lng'] ?: null,
            $datos['intencion_voto'],    $datos['votaria_a'] ?: null,
            $datos['motivo_voto'] ?: null, $datos['nivel_apoyo'],
            $datos['es_referente'],      $datos['referente_de'] ?: null,
            $datos['asiste_reuniones'],  $datos['frecuencia_reuniones'] ?: null,
            $datos['medio_contacto_preferido'] ?: null,
            $datos['observaciones'] ?: null,
            $datos['compromiso_voto'],   $datos['fecha_compromiso'] ?: null,
            $datos['donacion'],          $datos['tipo_donacion'] ?: null,
            $datos['circuito_id'] ?: null,
            $id,
        ]);
        header('Location: /contactos/ver.php?id=' . $id . '&ok=editado');
        exit;
    }
}

$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();

$titulo_pagina   = 'Editar contacto';
$incluir_leaflet = true;
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-pencil-square"></i>
        Editar: <?= limpiar($datos['nombre'] . ' ' . $datos['apellido']) ?>
    </h4>
    <a href="/contactos/ver.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>

<form method="POST" novalidate>
<input type="hidden" name="id" value="<?= $id ?>">

<?php
// Reutilizar el mismo HTML del formulario que en nuevo.php
// Incluimos el mismo bloque (copiado para evitar dependencia circular)
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white py-2"><i class="bi bi-person"></i> Datos personales</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" value="<?= limpiar($datos['nombre']) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Apellido <span class="text-danger">*</span></label>
                        <input type="text" name="apellido" class="form-control" value="<?= limpiar($datos['apellido']) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">DNI</label>
                        <input type="text" name="dni" class="form-control" value="<?= limpiar($datos['dni'] ?? '') ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Fecha de nacimiento</label>
                        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control" value="<?= limpiar($datos['fecha_nacimiento'] ?? '') ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Edad</label>
                        <input type="text" id="edad_calculada" class="form-control" readonly placeholder="Se calcula automáticamente">
                    </div>
                    <div class="col-sm-4"><label class="form-label">Celular</label><input type="tel" name="telefono_movil" class="form-control" value="<?= limpiar($datos['telefono_movil'] ?? '') ?>"></div>
                    <div class="col-sm-4"><label class="form-label">Teléfono fijo</label><input type="tel" name="telefono_fijo" class="form-control" value="<?= limpiar($datos['telefono_fijo'] ?? '') ?>"></div>
                    <div class="col-sm-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= limpiar($datos['email'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">WhatsApp</label><input type="tel" name="whatsapp" class="form-control" value="<?= limpiar($datos['whatsapp'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">Facebook</label><input type="text" name="facebook" class="form-control" value="<?= limpiar($datos['facebook'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white py-2"><i class="bi bi-house"></i> Dirección</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-sm-6"><label class="form-label">Calle</label><input type="text" name="calle" class="form-control" value="<?= limpiar($datos['calle'] ?? '') ?>"></div>
                    <div class="col-sm-2"><label class="form-label">Número</label><input type="text" name="numero" class="form-control" value="<?= limpiar($datos['numero'] ?? '') ?>"></div>
                    <div class="col-sm-4"><label class="form-label">Barrio</label><input type="text" name="barrio" class="form-control" value="<?= limpiar($datos['barrio'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">Localidad</label><input type="text" name="localidad" class="form-control" value="<?= limpiar($datos['localidad'] ?? '') ?>"></div>
                    <div class="col-sm-3"><label class="form-label">Código postal</label><input type="text" name="codigo_postal" class="form-control" value="<?= limpiar($datos['codigo_postal'] ?? '') ?>"></div>
                    <div class="col-sm-3">
                        <label class="form-label">Circuito</label>
                        <select name="circuito_id" class="form-select" <?= ($rol !== 'admin' && $cid) ? 'disabled' : '' ?>>
                            <option value="">-- Sin asignar --</option>
                            <?php foreach ($circuitos as $ci): ?>
                            <option value="<?= $ci['id'] ?>" <?= $datos['circuito_id'] == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($rol !== 'admin' && $cid): ?>
                        <input type="hidden" name="circuito_id" value="<?= $cid ?>">
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ubicación en mapa <small class="text-muted">(clic para actualizar)</small></label>
                        <div id="mapa-contacto" style="height:250px;border-radius:8px;border:1px solid #dee2e6"></div>
                        <div class="row g-2 mt-1">
                            <div class="col-sm-6"><input type="number" name="lat" id="lat" class="form-control form-control-sm" step="any" placeholder="Latitud" value="<?= limpiar($datos['lat'] ?? '') ?>"></div>
                            <div class="col-sm-6"><input type="number" name="lng" id="lng" class="form-control form-control-sm" step="any" placeholder="Longitud" value="<?= limpiar($datos['lng'] ?? '') ?>"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white py-2"><i class="bi bi-bar-chart"></i> Perfil político</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-sm-4">
                        <label class="form-label">Intención de voto</label>
                        <select name="intencion_voto" id="intencion_voto" class="form-select">
                            <?php foreach (['vota_nuestro'=>'Vota nuestro','vota_otro'=>'Vota otro','indeciso'=>'Indeciso','no_vota'=>'No vota','no_responde'=>'No responde'] as $v=>$t): ?>
                            <option value="<?= $v ?>" <?= $datos['intencion_voto'] === $v ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4" id="campo_votaria_a" style="display:<?= in_array($datos['intencion_voto'], ['vota_otro','indeciso']) ? 'block' : 'none' ?>">
                        <label class="form-label">¿A quién votaría?</label>
                        <input type="text" name="votaria_a" class="form-control" value="<?= limpiar($datos['votaria_a'] ?? '') ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Nivel de apoyo</label>
                        <select name="nivel_apoyo" class="form-select">
                            <?php for ($i=1;$i<=5;$i++): ?>
                            <option value="<?= $i ?>" <?= $datos['nivel_apoyo'] == $i ? 'selected' : '' ?>><?= $i ?> <?= str_repeat('★',$i) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Motivo / observaciones políticas</label><textarea name="motivo_voto" class="form-control" rows="2"><?= limpiar($datos['motivo_voto'] ?? '') ?></textarea></div>
                    <div class="col-sm-6">
                        <label class="form-label">Medio de contacto preferido</label>
                        <select name="medio_contacto_preferido" class="form-select">
                            <option value="">-- Sin preferencia --</option>
                            <?php foreach (['whatsapp'=>'WhatsApp','llamada'=>'Llamada','email'=>'Email','visita'=>'Visita personal'] as $v=>$t): ?>
                            <option value="<?= $v ?>" <?= ($datos['medio_contacto_preferido'] ?? '') === $v ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label d-block">Checkboxes</label>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="es_referente" value="1" <?= $datos['es_referente'] ? 'checked' : '' ?>><label class="form-check-label">Es referente</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="asiste_reuniones" value="1" <?= $datos['asiste_reuniones'] ? 'checked' : '' ?>><label class="form-check-label">Asiste a reuniones</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="compromiso_voto" value="1" <?= $datos['compromiso_voto'] ? 'checked' : '' ?>><label class="form-check-label">Comprometió voto</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="donacion" value="1" <?= $datos['donacion'] ? 'checked' : '' ?>><label class="form-check-label">Donó</label></div>
                    </div>
                    <div class="col-12"><label class="form-label">Observaciones generales</label><textarea name="observaciones" class="form-control" rows="2"><?= limpiar($datos['observaciones'] ?? '') ?></textarea></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar cambios</button>
    <a href="/contactos/ver.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancelar</a>
</div>
</form>

<?php
$lat_init = $datos['lat'] ?? -34.6037;
$lng_init = $datos['lng'] ?? -58.3816;
$script_extra = <<<JS
var mapa = L.map('mapa-contacto').setView([$lat_init, $lng_init], 14);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OpenStreetMap'}).addTo(mapa);
var marcador = null;
var latInput = document.getElementById('lat');
var lngInput = document.getElementById('lng');
if (latInput.value && lngInput.value) {
    marcador = L.marker([parseFloat(latInput.value), parseFloat(lngInput.value)]).addTo(mapa);
}
mapa.on('click', function(e) {
    if (marcador) mapa.removeLayer(marcador);
    marcador = L.marker(e.latlng).addTo(mapa);
    latInput.value = e.latlng.lat.toFixed(6);
    lngInput.value = e.latlng.lng.toFixed(6);
});
document.getElementById('fecha_nacimiento').addEventListener('change', function() {
    var fn = new Date(this.value);
    if (isNaN(fn)) return;
    var hoy = new Date(); var edad = hoy.getFullYear() - fn.getFullYear();
    var m = hoy.getMonth() - fn.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < fn.getDate())) edad--;
    document.getElementById('edad_calculada').value = edad + ' años';
});
document.getElementById('fecha_nacimiento').dispatchEvent(new Event('change'));
document.getElementById('intencion_voto').addEventListener('change', function() {
    document.getElementById('campo_votaria_a').style.display = ['vota_otro','indeciso'].includes(this.value) ? 'block' : 'none';
});
JS;
include '../includes/footer.php';
?>
