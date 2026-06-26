<?php
// Instalador: crea la base de datos y carga datos iniciales
session_start();

require_once __DIR__ . '/config/db.php';

$pasos  = [];
$errores = [];

function paso(string $msg): void { global $pasos; $pasos[] = $msg; }
function error_instalacion(string $msg): void { global $errores; $errores[] = $msg; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['instalar'] ?? '') === 'si') {

    try {
        $db = obtener_db();

        // Tablas
        $db->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre        TEXT    NOT NULL,
            email         TEXT    UNIQUE NOT NULL,
            password_hash TEXT    NOT NULL,
            rol           TEXT    NOT NULL DEFAULT 'vendedor',
            activo        INTEGER NOT NULL DEFAULT 1,
            creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS productos (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre       TEXT    NOT NULL,
            litros       INTEGER NOT NULL,
            precio_venta REAL    NOT NULL DEFAULT 0,
            activo       INTEGER NOT NULL DEFAULT 1
        );

        CREATE TABLE IF NOT EXISTS stock (
            id                   INTEGER PRIMARY KEY AUTOINCREMENT,
            producto_id          INTEGER NOT NULL UNIQUE,
            cantidad             INTEGER NOT NULL DEFAULT 0,
            ultima_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (producto_id) REFERENCES productos(id)
        );

        CREATE TABLE IF NOT EXISTS costos (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre      TEXT    NOT NULL,
            tipo        TEXT    NOT NULL DEFAULT 'variable',
            categoria   TEXT    NOT NULL DEFAULT 'insumo',
            monto       REAL    NOT NULL DEFAULT 0,
            unidad      TEXT,
            producto_id INTEGER,
            activo      INTEGER NOT NULL DEFAULT 1,
            creado_en   DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (producto_id) REFERENCES productos(id)
        );

        CREATE TABLE IF NOT EXISTS clientes (
            id        INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre    TEXT NOT NULL,
            direccion TEXT NOT NULL,
            barrio    TEXT,
            telefono  TEXT,
            email     TEXT,
            lat       REAL,
            lng       REAL,
            notas     TEXT,
            activo    INTEGER NOT NULL DEFAULT 1,
            creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS ventas (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            cliente_id INTEGER NOT NULL,
            fecha      DATE    NOT NULL,
            total      REAL    NOT NULL DEFAULT 0,
            estado     TEXT    NOT NULL DEFAULT 'pendiente',
            notas      TEXT,
            usuario_id INTEGER,
            creado_en  DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (cliente_id)  REFERENCES clientes(id),
            FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)
        );

        CREATE TABLE IF NOT EXISTS detalle_ventas (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            venta_id        INTEGER NOT NULL,
            producto_id     INTEGER NOT NULL,
            cantidad        INTEGER NOT NULL,
            precio_unitario REAL    NOT NULL,
            FOREIGN KEY (venta_id)    REFERENCES ventas(id) ON DELETE CASCADE,
            FOREIGN KEY (producto_id) REFERENCES productos(id)
        );

        CREATE TABLE IF NOT EXISTS produccion (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            fecha        DATE    NOT NULL,
            producto_id  INTEGER NOT NULL,
            cantidad     INTEGER NOT NULL,
            observaciones TEXT,
            usuario_id   INTEGER,
            creado_en    DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (producto_id) REFERENCES productos(id),
            FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)
        );

        CREATE TABLE IF NOT EXISTS repartos (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            fecha          DATE    NOT NULL,
            repartidor_id  INTEGER,
            estado         TEXT    NOT NULL DEFAULT 'planificado',
            notas          TEXT,
            creado_en      DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (repartidor_id) REFERENCES usuarios(id)
        );

        CREATE TABLE IF NOT EXISTS detalle_repartos (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            reparto_id     INTEGER NOT NULL,
            venta_id       INTEGER NOT NULL,
            orden          INTEGER NOT NULL DEFAULT 0,
            entregado      INTEGER NOT NULL DEFAULT 0,
            notas_entrega  TEXT,
            FOREIGN KEY (reparto_id) REFERENCES repartos(id) ON DELETE CASCADE,
            FOREIGN KEY (venta_id)   REFERENCES ventas(id)
        );
        ");
        paso("Tablas creadas correctamente.");

        // Usuario admin por defecto
        $email = 'admin@agua.local';
        $existente = $db->prepare("SELECT id FROM usuarios WHERE email = ?")->execute([$email]);
        $existe = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?")->execute([$email])
                  && $db->query("SELECT COUNT(*) FROM usuarios WHERE email = '$email'")->fetchColumn();

        if (!$existe) {
            $hash = password_hash('admin123', PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, 'admin')")
               ->execute(['Administrador', $email, $hash]);
            paso("Usuario admin creado: admin@agua.local / admin123");
        } else {
            paso("Usuario admin ya existía.");
        }

        // Productos base
        $count_prod = $db->query("SELECT COUNT(*) FROM productos")->fetchColumn();
        if ($count_prod == 0) {
            $db->exec("
                INSERT INTO productos (nombre, litros, precio_venta) VALUES ('Bidón 12 litros', 12, 500);
                INSERT INTO productos (nombre, litros, precio_venta) VALUES ('Bidón 20 litros', 20, 700);
            ");
            $db->exec("
                INSERT INTO stock (producto_id, cantidad) SELECT id, 0 FROM productos;
            ");
            paso("Productos base creados (Bidón 12L y 20L).");
        } else {
            paso("Productos ya existían.");
        }

        // Costos de ejemplo
        $count_costos = $db->query("SELECT COUNT(*) FROM costos")->fetchColumn();
        if ($count_costos == 0) {
            $db->exec("
                INSERT INTO costos (nombre, tipo, categoria, monto, unidad, producto_id) VALUES
                ('Agua (por bidon 12L)', 'variable', 'insumo', 50, 'por_bidon', 1),
                ('Agua (por bidon 20L)', 'variable', 'insumo', 80, 'por_bidon', 2),
                ('Tapas y etiquetas 12L', 'variable', 'insumo', 30, 'por_bidon', 1),
                ('Tapas y etiquetas 20L', 'variable', 'insumo', 40, 'por_bidon', 2),
                ('Alquiler local', 'fijo', 'servicio', 80000, 'mensual', NULL),
                ('Electricidad', 'fijo', 'servicio', 15000, 'mensual', NULL),
                ('Combustible reparto', 'variable', 'servicio', 5000, 'mensual', NULL);
            ");
            paso("Costos de ejemplo cargados.");
        } else {
            paso("Costos ya existían.");
        }

    } catch (Exception $e) {
        error_instalacion("Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalador — AguaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:600px">
    <div class="text-center mb-4">
        <i class="bi bi-droplet-fill text-primary" style="font-size:3rem"></i>
        <h2 class="fw-bold">AguaGest — Instalador</h2>
        <p class="text-muted">Inicialización del sistema de gestión de agua envasada</p>
    </div>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger">
            <strong>Errores:</strong><ul class="mb-0 mt-1">
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($pasos)): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-semibold mb-3"><i class="bi bi-check-circle text-success"></i> Instalación completada</h6>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($pasos as $p): ?>
                        <li><i class="bi bi-check text-success"></i> <?= htmlspecialchars($p) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="d-grid">
            <a href="/agua/index.php" class="btn btn-primary btn-lg">
                <i class="bi bi-box-arrow-in-right"></i> Ir al login
            </a>
        </div>
        <p class="text-center text-muted mt-3 small">
            Credenciales por defecto: <strong>admin@agua.local</strong> / <strong>admin123</strong>
        </p>
    <?php else: ?>
        <div class="card mb-4">
            <div class="card-body">
                <h6 class="fw-semibold">Este instalador va a:</h6>
                <ul>
                    <li>Crear la base de datos SQLite en <code>data/agua.db</code></li>
                    <li>Crear todas las tablas necesarias</li>
                    <li>Cargar el usuario administrador inicial</li>
                    <li>Cargar los productos (Bidón 12L y 20L)</li>
                    <li>Cargar costos de ejemplo</li>
                </ul>
                <div class="alert alert-warning mb-0">
                    <i class="bi bi-exclamation-triangle"></i>
                    Si ya instalaste, volver a ejecutar <strong>no</strong> borra datos existentes.
                </div>
            </div>
        </div>
        <form method="POST" class="d-grid">
            <input type="hidden" name="instalar" value="si">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="bi bi-database-add"></i> Instalar ahora
            </button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
