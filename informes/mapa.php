<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$rol = $_SESSION['rol'];
$cid = circuito_id();

// Obtener contactos con coordenadas
$sql = "SELECT id, nombre, apellido, intencion_voto, votaria_a, barrio, calle, numero, lat, lng
        FROM contactos
        WHERE lat IS NOT NULL AND lng IS NOT NULL";
$params = [];
if ($rol === 'referente' && $cid) {
    $sql     .= " AND circuito_id = ?";
    $params[] = $cid;
}
$stmt = $db->prepare($sql);
$stmt->execute($params);
$contactos = $stmt->fetchAll();

// Obtener centros de circuitos con coordenadas
$circuitos = $db->query("SELECT id, nombre, lat, lng FROM circuitos WHERE lat IS NOT NULL AND lng IS NOT NULL")->fetchAll();

// Serializar para JS
$contactos_json = json_encode($contactos);
$circuitos_json = json_encode($circuitos);

$titulo_pagina   = 'Mapa territorial';
$incluir_leaflet = true;
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0"><i class="bi bi-pin-map"></i> Mapa territorial</h4>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <span class="badge bg-success">Vota nuestro</span>
        <span class="badge bg-danger">Vota otro</span>
        <span class="badge bg-warning text-dark">Indeciso</span>
        <span class="badge bg-secondary">No vota/No responde</span>
    </div>
</div>

<div id="mapa-territorial" style="height:calc(100vh - 160px);border-radius:8px;border:1px solid #dee2e6"></div>

<?php
$script_extra = <<<JS
var mapa = L.map('mapa-territorial').setView([-34.6037, -58.3816], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(mapa);

// Colores según intención de voto
var colores = {
    'vota_nuestro': '#198754',
    'vota_otro':    '#dc3545',
    'indeciso':     '#ffc107',
    'no_vota':      '#6c757d',
    'no_responde':  '#343a40'
};

var contactos = $contactos_json;
var circuitos = $circuitos_json;

// Función para crear ícono coloreado
function iconColor(color) {
    return L.divIcon({
        className: '',
        html: '<div style="width:14px;height:14px;border-radius:50%;background:' + color + ';border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,.5)"></div>',
        iconSize: [14, 14],
        iconAnchor: [7, 7],
    });
}

// Marcadores de contactos agrupados para mejor rendimiento
var grupos = {};
Object.keys(colores).forEach(function(iv) {
    grupos[iv] = L.layerGroup().addTo(mapa);
});

contactos.forEach(function(c) {
    var iv    = c.intencion_voto || 'no_responde';
    var color = colores[iv] || '#343a40';
    var textos = {
        'vota_nuestro': 'Vota nuestro',
        'vota_otro':    'Vota otro',
        'indeciso':     'Indeciso',
        'no_vota':      'No vota',
        'no_responde':  'No responde'
    };
    var nombre = c.apellido + ', ' + c.nombre;
    var popup = '<div style="min-width:160px">'
        + '<strong>' + nombre + '</strong><br>'
        + '<span style="color:' + color + '"><b>' + (textos[iv] || iv) + '</b></span>';
    if (c.votaria_a) {
        popup += '<br><small>Votaría a: <b>' + c.votaria_a + '</b></small>';
    }
    if (c.barrio) {
        popup += '<br><small class="text-muted">' + (c.calle || '') + ' ' + (c.numero || '') + ', ' + c.barrio + '</small>';
    }
    popup += '<br><a href="/contactos/ver.php?id=' + c.id + '" target="_blank" style="font-size:.8em">Ver ficha →</a>';
    popup += '</div>';

    L.marker([parseFloat(c.lat), parseFloat(c.lng)], {icon: iconColor(color)})
     .bindPopup(popup)
     .addTo(grupos[iv]);
});

// Marcadores de circuitos (estrella)
circuitos.forEach(function(ci) {
    L.marker([parseFloat(ci.lat), parseFloat(ci.lng)], {
        icon: L.divIcon({
            className: '',
            html: '<div style="width:20px;height:20px;border-radius:4px;background:#0d6efd;color:white;display:flex;align-items:center;justify-content:center;font-size:12px;border:2px solid white;box-shadow:0 1px 4px rgba(0,0,0,.5)">C</div>',
            iconSize: [20, 20],
            iconAnchor: [10, 10],
        })
    }).bindPopup('<strong>Circuito: ' + ci.nombre + '</strong>').addTo(mapa);
});

// Control de capas
var overlays = {
    'Vota nuestro (' + (grupos['vota_nuestro'] ? grupos['vota_nuestro'].getLayers().length : 0) + ')': grupos['vota_nuestro'],
    'Vota otro':   grupos['vota_otro'],
    'Indeciso':    grupos['indeciso'],
    'No vota':     grupos['no_vota'],
    'No responde': grupos['no_responde'],
};
L.control.layers(null, overlays, {collapsed: false}).addTo(mapa);

// Ajustar vista si hay marcadores
var bounds = [];
contactos.forEach(function(c) { bounds.push([parseFloat(c.lat), parseFloat(c.lng)]); });
if (bounds.length > 0) {
    try { mapa.fitBounds(bounds, {padding: [20, 20]}); } catch(e) {}
}
JS;
include '../includes/footer.php'; ?>
