// Helpers reutilizables para mapas Leaflet en toda la app

// Colores por intención de voto
var COLORES_IV = {
    'vota_nuestro': '#198754',
    'vota_otro':    '#dc3545',
    'indeciso':     '#ffc107',
    'no_vota':      '#6c757d',
    'no_responde':  '#343a40',
};

// Crea un ícono circular coloreado
function crearIcono(color, size) {
    size = size || 14;
    return L.divIcon({
        className: '',
        html: '<div style="width:' + size + 'px;height:' + size + 'px;border-radius:50%;'
            + 'background:' + color + ';border:2px solid white;'
            + 'box-shadow:0 1px 3px rgba(0,0,0,.5)"></div>',
        iconSize:   [size, size],
        iconAnchor: [size / 2, size / 2],
        popupAnchor:[0, -(size / 2)],
    });
}

// Inicializa un mapa Leaflet con tile OpenStreetMap
function iniciarMapa(id, lat, lng, zoom) {
    lat  = lat  || -34.6037;
    lng  = lng  || -58.3816;
    zoom = zoom || 13;
    var mapa = L.map(id).setView([lat, lng], zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
    }).addTo(mapa);
    return mapa;
}

// Agrega un marcador de ubicación con clic para actualizar inputs lat/lng
function marcadorEditable(mapa, latInput, lngInput) {
    var marcador = null;

    // Colocar marcador inicial si ya hay coordenadas
    var latVal = parseFloat(latInput.value);
    var lngVal = parseFloat(lngInput.value);
    if (!isNaN(latVal) && !isNaN(lngVal)) {
        marcador = L.marker([latVal, lngVal]).addTo(mapa);
    }

    // Clic en mapa → mover marcador y actualizar inputs
    mapa.on('click', function(e) {
        if (marcador) mapa.removeLayer(marcador);
        marcador = L.marker(e.latlng).addTo(mapa);
        latInput.value = e.latlng.lat.toFixed(6);
        lngInput.value = e.latlng.lng.toFixed(6);
    });

    // Cambio manual en inputs → mover marcador
    function sincronizar() {
        var la = parseFloat(latInput.value);
        var ln = parseFloat(lngInput.value);
        if (!isNaN(la) && !isNaN(ln)) {
            if (marcador) mapa.removeLayer(marcador);
            marcador = L.marker([la, ln]).addTo(mapa);
            mapa.setView([la, ln], 15);
        }
    }
    latInput.addEventListener('change', sincronizar);
    lngInput.addEventListener('change', sincronizar);

    return function() { return marcador; };
}
