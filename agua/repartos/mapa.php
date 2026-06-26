<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerir_login();

$db = obtener_db();
$id = (int)($_GET['id'] ?? 0);

$reparto = $db->prepare("SELECT r.*, u.nombre AS repartidor FROM repartos r LEFT JOIN usuarios u ON u.id=r.repartidor_id WHERE r.id=?");
$reparto->execute([$id]);
$reparto = $reparto->fetch();
if (!$reparto) { header('Location: /agua/repartos/listado.php'); exit; }
if (es_repartidor() && $reparto['repartidor_id'] != usuario_id()) { header('Location: /agua/repartos/listado.php'); exit; }

$paradas = $db->prepare("
    SELECT dr.id AS dr_id, dr.orden, dr.entregado, dr.notas_entrega,
           v.id AS venta_id, v.total,
           c.nombre AS cliente, c.direccion, c.barrio, c.telefono, c.lat, c.lng,
           GROUP_CONCAT(p.litros || 'L x' || dv.cantidad, ' + ') AS productos_str
    FROM detalle_repartos dr
    JOIN ventas v ON v.id=dr.venta_id
    JOIN clientes c ON c.id=v.cliente_id
    JOIN detalle_ventas dv ON dv.venta_id=v.id
    JOIN productos p ON p.id=dv.producto_id
    WHERE dr.reparto_id=?
    GROUP BY dr.id
    ORDER BY dr.orden
");
$paradas->execute([$id]);
$paradas = $paradas->fetchAll();

$paradas_json = json_encode(array_map(fn($p) => [
    'id'       => $p['dr_id'],
    'venta_id' => $p['venta_id'],
    'orden'    => $p['orden'],
    'cliente'  => $p['cliente'],
    'direccion'=> $p['direccion'],
    'barrio'   => $p['barrio'],
    'telefono' => $p['telefono'],
    'lat'      => (float)$p['lat'],
    'lng'      => (float)$p['lng'],
    'total'    => $p['total'],
    'productos'=> $p['productos_str'],
    'entregado'=> (bool)$p['entregado'],
    'nota'     => $p['notas_entrega'],
], $paradas));

$css_extra = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
body { overflow: hidden; }
#main { display: flex; flex-direction: column; height: 100vh; }
.topbar { flex-shrink: 0; }
.content-area { flex: 1; padding: 0; display: flex; overflow: hidden; }
#panel-lateral { width: 340px; overflow-y: auto; border-right: 1px solid #e2e8f0; background: #fff; flex-shrink: 0; }
#mapa-reparto  { flex: 1; }
@media(max-width:768px) { #panel-lateral { display: none; } #mapa-reparto { width: 100%; } }
.parada-item { padding: .75rem 1rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background .1s; }
.parada-item:hover { background: #f8fafc; }
.parada-item.entregado { opacity: .6; }
.parada-num { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .78rem; font-weight: 700; flex-shrink: 0; }
</style>';

$titulo_pagina = "Mapa Reparto #$id";
include __DIR__ . '/../includes/header.php';
?>

<div id="panel-lateral">
    <div class="p-3 border-bottom">
        <h6 class="mb-1 fw-semibold">Reparto #<?= $id ?> — <?= formatear_fecha($reparto['fecha']) ?></h6>
        <div class="small text-muted"><?= h($reparto['repartidor'] ?? 'Sin asignar') ?> · <?= estado_badge($reparto['estado']) ?></div>
    </div>
    <div id="lista-paradas"></div>
</div>

<div id="mapa-reparto"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const PARADAS = <?= $paradas_json ?>;
const PUEDE_MARCAR = <?= json_encode(!es_repartidor() || $reparto['repartidor_id'] == usuario_id()) ?>;

const mapa = L.map('mapa-reparto').setView([-34.6037, -58.3816], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OpenStreetMap'}).addTo(mapa);

const iconos = {};
function getIcono(orden, entregado) {
    const color = entregado ? '#22c55e' : '#0284c7';
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="32" height="40" viewBox="0 0 32 40">
        <path d="M16 0C7.2 0 0 7.2 0 16c0 12 16 24 16 24s16-12 16-24C32 7.2 24.8 0 16 0z" fill="${color}"/>
        <text x="16" y="21" text-anchor="middle" fill="white" font-size="13" font-weight="bold" font-family="sans-serif">${orden}</text>
    </svg>`;
    return L.divIcon({ html: svg, iconSize: [32,40], iconAnchor: [16,40], popupAnchor: [0,-40], className: '' });
}

const marcadores = {};
const bounds = [];

PARADAS.forEach(p => {
    if (!p.lat || !p.lng) return;
    bounds.push([p.lat, p.lng]);

    const marker = L.marker([p.lat, p.lng], {icon: getIcono(p.orden, p.entregado)}).addTo(mapa);
    const telefonoHtml = p.telefono ? `<br><a href="tel:${p.telefono}">📞 ${p.telefono}</a>` : '';
    const btnMarcar = PUEDE_MARCAR && !p.entregado
        ? `<hr style="margin:.4rem 0"><input id="nota-${p.id}" type="text" placeholder="Nota opcional" style="width:100%;margin-bottom:4px;padding:2px 4px;font-size:12px">
           <button onclick="marcarEntregado(${p.id},${p.venta_id})" style="background:#22c55e;color:#fff;border:none;border-radius:4px;padding:2px 8px;cursor:pointer">✓ Marcar entregado</button>`
        : (p.entregado ? '<span style="color:#22c55e;font-weight:bold">✓ Entregado</span>' : '');

    marker.bindPopup(`
        <b>${p.orden}. ${p.cliente}</b><br>
        <small>${p.direccion}</small>${telefonoHtml}<br>
        <small>${p.productos}</small><br>
        <b>$${p.total.toLocaleString('es-AR')}</b>
        ${btnMarcar}
    `, {maxWidth: 240});

    marcadores[p.id] = marker;
});

if (bounds.length) mapa.fitBounds(bounds, {padding:[30,30]});

// Dibujar línea de ruta
const coords = PARADAS.filter(p => p.lat && p.lng).map(p => [p.lat, p.lng]);
if (coords.length > 1) {
    L.polyline(coords, {color:'#0284c7', weight:3, opacity:.6, dashArray:'8,6'}).addTo(mapa);
}

// Panel lateral
function renderPanel() {
    const contenedor = document.getElementById('lista-paradas');
    contenedor.innerHTML = PARADAS.map(p => `
        <div class="parada-item d-flex gap-2 align-items-start ${p.entregado?'entregado':''}" onclick="irA(${p.id})">
            <span class="parada-num" style="background:${p.entregado?'#22c55e':'#0284c7'};color:#fff">${p.orden}</span>
            <div class="flex-grow-1">
                <div class="fw-semibold small">${p.cliente}</div>
                <div class="text-muted" style="font-size:.72rem">${p.direccion}</div>
                <div style="font-size:.72rem">${p.productos}</div>
            </div>
            ${p.entregado ? '<span style="color:#22c55e;font-size:1.2rem">✓</span>' : ''}
        </div>
    `).join('');
}

function irA(id) {
    const p = PARADAS.find(x => x.id === id);
    if (p && p.lat && p.lng) {
        mapa.setView([p.lat, p.lng], 17);
        marcadores[id]?.openPopup();
    }
}

function marcarEntregado(dr_id, venta_id) {
    const nota = document.getElementById('nota-'+dr_id)?.value || '';
    const fd = new FormData();
    fd.append('accion', 'marcar');
    fd.append('detalle_id', dr_id);
    fd.append('venta_id', venta_id);
    fd.append('nota_entrega', nota);
    fetch('/agua/repartos/ver.php?id=<?= $id ?>', {method:'POST', body:fd})
        .then(() => {
            const p = PARADAS.find(x => x.id === dr_id);
            if (p) {
                p.entregado = true;
                marcadores[dr_id]?.setIcon(getIcono(p.orden, true));
                marcadores[dr_id]?.closePopup();
            }
            renderPanel();
        });
}

renderPanel();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
