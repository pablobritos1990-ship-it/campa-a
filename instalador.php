<?php
// Instalador: crea la base de datos, tablas y datos de ejemplo
// Solo se ejecuta una vez; si la DB ya existe, muestra aviso

$db_path = __DIR__ . '/data/campana.db';
$dir     = dirname($db_path);

// Bloqueo: si la base ya existe, no vuelve a ejecutar
if (file_exists($db_path)) {
    echo '<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:20px;
          border:2px solid #f59e0b;border-radius:8px;background:#fffbeb">
          <h2 style="color:#b45309">⚠ La base de datos ya existe</h2>
          <p>El instalador no puede ejecutarse dos veces. Si querés reinstalar, eliminá el archivo
          <code>data/campana.db</code> primero.</p>
          <a href="/index.php" style="color:#2563eb">→ Ir al login</a></div>';
    exit;
}

// Crear directorio data/ si no existe
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    // ── Creación de tablas ───────────────────────────────────────────────────
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS usuarios (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre          TEXT NOT NULL,
        email           TEXT NOT NULL UNIQUE,
        password_hash   TEXT NOT NULL,
        telefono        TEXT,
        rol             TEXT NOT NULL CHECK(rol IN ('admin','referente','militante')),
        circuito_id     INTEGER,
        activo          INTEGER NOT NULL DEFAULT 1,
        created_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );

    CREATE TABLE IF NOT EXISTS circuitos (
        id                  INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre              TEXT NOT NULL,
        descripcion         TEXT,
        lat                 REAL,
        lng                 REAL,
        referente_nombre    TEXT,
        referente_telefono  TEXT,
        referente_email     TEXT,
        meta_votos          INTEGER DEFAULT 0,
        created_at          TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );

    CREATE TABLE IF NOT EXISTS contactos (
        id                      INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre                  TEXT NOT NULL,
        apellido                TEXT NOT NULL,
        dni                     TEXT,
        fecha_nacimiento        TEXT,
        telefono_movil          TEXT,
        telefono_fijo           TEXT,
        email                   TEXT,
        whatsapp                TEXT,
        facebook                TEXT,
        calle                   TEXT,
        numero                  TEXT,
        barrio                  TEXT,
        localidad               TEXT,
        codigo_postal           TEXT,
        lat                     REAL,
        lng                     REAL,
        intencion_voto          TEXT DEFAULT 'no_responde'
                                    CHECK(intencion_voto IN
                                    ('vota_nuestro','vota_otro','indeciso','no_vota','no_responde')),
        votaria_a               TEXT,
        motivo_voto             TEXT,
        nivel_apoyo             INTEGER DEFAULT 3 CHECK(nivel_apoyo BETWEEN 1 AND 5),
        es_referente            INTEGER DEFAULT 0,
        referente_de            TEXT,
        asiste_reuniones        INTEGER DEFAULT 0,
        frecuencia_reuniones    TEXT,
        medio_contacto_preferido TEXT,
        observaciones           TEXT,
        compromiso_voto         INTEGER DEFAULT 0,
        fecha_compromiso        TEXT,
        donacion                INTEGER DEFAULT 0,
        tipo_donacion           TEXT,
        circuito_id             INTEGER REFERENCES circuitos(id),
        creado_por              INTEGER REFERENCES usuarios(id),
        created_at              TEXT NOT NULL DEFAULT (datetime('now','localtime')),
        updated_at              TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );

    CREATE TABLE IF NOT EXISTS interacciones (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        contacto_id     INTEGER NOT NULL REFERENCES contactos(id) ON DELETE CASCADE,
        usuario_id      INTEGER REFERENCES usuarios(id),
        fecha           TEXT NOT NULL,
        tipo            TEXT NOT NULL CHECK(tipo IN ('llamada','visita','whatsapp','email','otro')),
        resumen         TEXT,
        proxima_accion  TEXT,
        created_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );

    CREATE TABLE IF NOT EXISTS actividades (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre          TEXT NOT NULL,
        fecha_inicio    TEXT NOT NULL,
        fecha_fin       TEXT,
        lugar           TEXT,
        tipo            TEXT CHECK(tipo IN ('volanteada','reunion','mitin','taller','puerta_a_puerta')),
        responsable_id  INTEGER REFERENCES usuarios(id),
        descripcion     TEXT,
        estado          TEXT DEFAULT 'planificada'
                            CHECK(estado IN ('planificada','en_curso','realizada','cancelada')),
        circuito_id     INTEGER REFERENCES circuitos(id),
        created_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );

    CREATE TABLE IF NOT EXISTS asistencia_actividades (
        id                  INTEGER PRIMARY KEY AUTOINCREMENT,
        actividad_id        INTEGER NOT NULL REFERENCES actividades(id) ON DELETE CASCADE,
        contacto_id         INTEGER REFERENCES contactos(id),
        nombre_externo      TEXT,
        telefono_externo    TEXT
    );

    CREATE TABLE IF NOT EXISTS tareas (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        descripcion     TEXT NOT NULL,
        fecha_limite    TEXT,
        asignada_a      INTEGER REFERENCES usuarios(id),
        contacto_id     INTEGER REFERENCES contactos(id),
        actividad_id    INTEGER REFERENCES actividades(id),
        estado          TEXT DEFAULT 'pendiente'
                            CHECK(estado IN ('pendiente','en_curso','completada','cancelada')),
        creado_por      INTEGER REFERENCES usuarios(id),
        created_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    ");

    // ── Usuario admin ────────────────────────────────────────────────────────
    $hash_admin = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['Administrador', 'admin@campana.com', $hash_admin]);
    $admin_id = $pdo->lastInsertId();

    // ── Circuitos de ejemplo ─────────────────────────────────────────────────
    $circuitos = [
        ['Centro Histórico', 'Zona céntrica y casco histórico de la ciudad', -34.6037, -58.3816, 'María González', '11-4444-1111', 'maria@ejemplo.com', 500],
        ['Norte Industrial', 'Barrios obreros del sector norte',             -34.5800, -58.4100, 'Carlos Pérez',   '11-4444-2222', 'carlos@ejemplo.com', 350],
        ['Sur Residencial',  'Barrios residenciales del sector sur',         -34.6300, -58.3600, 'Ana Martínez',   '11-4444-3333', 'ana@ejemplo.com',    420],
    ];
    $stmt_c = $pdo->prepare("INSERT INTO circuitos (nombre, descripcion, lat, lng, referente_nombre, referente_telefono, referente_email, meta_votos) VALUES (?,?,?,?,?,?,?,?)");
    $circ_ids = [];
    foreach ($circuitos as $c) {
        $stmt_c->execute($c);
        $circ_ids[] = $pdo->lastInsertId();
    }

    // ── Usuarios de ejemplo ──────────────────────────────────────────────────
    $hash_ref = password_hash('ref123', PASSWORD_DEFAULT);
    $hash_mil = password_hash('mil123', PASSWORD_DEFAULT);
    $stmt_u = $pdo->prepare("INSERT INTO usuarios (nombre, email, password_hash, telefono, rol, circuito_id) VALUES (?,?,?,?,?,?)");
    $stmt_u->execute(['Juan Referente', 'referente@campana.com', $hash_ref, '11-5555-1111', 'referente', $circ_ids[0]]);
    $ref_id = $pdo->lastInsertId();
    $stmt_u->execute(['Laura Militante', 'militante@campana.com', $hash_mil, '11-6666-1111', 'militante', $circ_ids[0]]);
    $mil_id = $pdo->lastInsertId();

    // ── Contactos de ejemplo ─────────────────────────────────────────────────
    $contactos = [
        ['Roberto',   'Sánchez',  '12345678', '1985-03-15', '11-1111-0001', '', 'roberto@mail.com',  'vota_nuestro', null,          null,          5, $circ_ids[0]],
        ['Patricia',  'López',    '23456789', '1990-07-22', '11-1111-0002', '', 'patricia@mail.com', 'vota_nuestro', null,          null,          4, $circ_ids[0]],
        ['Sergio',    'Fernández','34567890', '1978-11-05', '11-1111-0003', '', '',                  'vota_nuestro', null,          null,          5, $circ_ids[1]],
        ['Claudia',   'Romero',   '45678901', '1995-02-18', '11-1111-0004', '', 'claudia@mail.com',  'vota_nuestro', null,          null,          4, $circ_ids[1]],
        ['Diego',     'Castillo', '56789012', '1983-08-30', '11-1111-0005', '', '',                  'vota_nuestro', null,          null,          3, $circ_ids[2]],
        ['Verónica',  'Morales',  '67890123', '1992-04-12', '11-1111-0006', '', 'vero@mail.com',     'indeciso',     'Martínez',    'Escuché bien al candidato pero no me convence del todo', 3, $circ_ids[0]],
        ['Gustavo',   'Jiménez',  '78901234', '1975-09-25', '11-1111-0007', '', '',                  'indeciso',     'Partido Verde','Propuesta ambiental interesante pero dudo', 2, $circ_ids[0]],
        ['Cecilia',   'Herrera',  '89012345', '1988-12-03', '11-1111-0008', '', 'ceci@mail.com',     'indeciso',     'Gómez del FIT','Simpatiza con la izquierda, abierto a convencer', 3, $circ_ids[1]],
        ['Fernando',  'Díaz',     '90123456', '1970-06-14', '11-1111-0009', '', '',                  'vota_otro',    'Martínez',    'Votó siempre a esa fuerza', 1, $circ_ids[1]],
        ['Marcela',   'Torres',   '01234567', '1993-01-08', '11-1111-0010', '', 'marce@mail.com',    'vota_otro',    'Gómez del FIT','Militante activo de otra agrupación', 1, $circ_ids[2]],
        ['Héctor',    'Ramírez',  '11223344', '1965-05-20', '11-1111-0011', '', '',                  'vota_otro',    'Partido Verde','Amigo del candidato rival', 1, $circ_ids[2]],
        ['Natalia',   'Vargas',   '22334455', '1998-10-17', '11-1111-0012', '', 'nati@mail.com',     'no_vota',      null,          'Primera vez habilitada, no está interesada', 2, $circ_ids[0]],
        ['Eduardo',   'Cruz',     '33445566', '1945-03-28', '11-1111-0013', '', '',                  'no_vota',      null,          'Edad avanzada, dificultad para movilizarse', 2, $circ_ids[1]],
        ['Silvia',    'Mendoza',  '44556677', '1987-07-11', '11-1111-0014', '', 'silvia@mail.com',   'no_responde',  null,          'No atendió el llamado', 2, $circ_ids[2]],
        ['Adrián',    'Ruiz',     '55667788', '1982-02-24', '11-1111-0015', '', '',                  'indeciso',     'Martínez',    'Pendiente de segunda visita', 3, $circ_ids[0]],
    ];

    $stmt_cont = $pdo->prepare("
        INSERT INTO contactos
            (nombre, apellido, dni, fecha_nacimiento, telefono_movil, email,
             intencion_voto, votaria_a, motivo_voto, nivel_apoyo,
             circuito_id, creado_por,
             calle, numero, barrio, localidad, lat, lng)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $calles   = ['Rivadavia', 'Corrientes', 'San Martín', 'Belgrano', 'Mitre'];
    $barrios  = ['Centro', 'Palermo', 'Flores', 'Almagro', 'Boedo'];
    $localidades = ['CABA', 'Quilmes', 'Lomas de Zamora', 'La Plata', 'Morón'];

    foreach ($contactos as $i => $c) {
        $lat_var = $c[11] === $circ_ids[0] ? -34.6037 : ($c[11] === $circ_ids[1] ? -34.5800 : -34.6300);
        $lng_var = $c[11] === $circ_ids[0] ? -58.3816 : ($c[11] === $circ_ids[1] ? -58.4100 : -58.3600);
        $stmt_cont->execute([
            $c[0], $c[1], $c[2], $c[3], $c[4], $c[5],
            $c[6], $c[7], $c[8], $c[9],
            $c[10], $admin_id,
            $calles[$i % 5], (100 + $i * 13), $barrios[$i % 5], $localidades[$i % 5],
            $lat_var + (($i * 0.003) - 0.02), $lng_var + (($i * 0.004) - 0.03),
        ]);
    }

    // ── Actividades de ejemplo ───────────────────────────────────────────────
    $pdo->prepare("INSERT INTO actividades (nombre, fecha_inicio, lugar, tipo, responsable_id, descripcion, estado, circuito_id) VALUES (?,?,?,?,?,?,?,?)")
        ->execute(['Volanteada Centro', date('Y-m-d'), 'Plaza Central', 'volanteada', $ref_id, 'Distribución de material en la plaza', 'planificada', $circ_ids[0]]);
    $act_id = $pdo->lastInsertId();

    // ── Tareas de ejemplo ────────────────────────────────────────────────────
    $pdo->prepare("INSERT INTO tareas (descripcion, fecha_limite, asignada_a, estado, creado_por) VALUES (?,?,?,?,?)")
        ->execute(['Llamar a los indecisos del circuito Centro', date('Y-m-d', strtotime('+3 days')), $mil_id, 'pendiente', $admin_id]);
    $pdo->prepare("INSERT INTO tareas (descripcion, fecha_limite, asignada_a, actividad_id, estado, creado_por) VALUES (?,?,?,?,?,?)")
        ->execute(['Preparar material para volanteada', date('Y-m-d', strtotime('+1 day')), $ref_id, $act_id, 'pendiente', $admin_id]);

    // Fin OK
    $conteo_contactos  = $pdo->query("SELECT COUNT(*) FROM contactos")->fetchColumn();
    $conteo_circuitos  = $pdo->query("SELECT COUNT(*) FROM circuitos")->fetchColumn();
    $conteo_usuarios   = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

} catch (PDOException $e) {
    // Si algo falla, eliminar la DB incompleta para que se pueda reintentar
    if (file_exists($db_path)) unlink($db_path);
    die('<div style="font-family:sans-serif;padding:20px;color:red">
         <h2>Error durante la instalación</h2><pre>' . htmlspecialchars($e->getMessage()) . '</pre></div>');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalador — Campaña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width:650px;margin-top:60px">
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0"><i class="bi bi-check-circle"></i> Instalación completada</h4>
        </div>
        <div class="card-body">
            <h5 class="mb-3">Resumen de datos instalados</h5>
            <table class="table table-bordered">
                <tr><td>Usuarios</td><td><strong><?= $conteo_usuarios ?></strong></td></tr>
                <tr><td>Circuitos</td><td><strong><?= $conteo_circuitos ?></strong></td></tr>
                <tr><td>Contactos de ejemplo</td><td><strong><?= $conteo_contactos ?></strong></td></tr>
            </table>

            <h5 class="mt-4 mb-3">Credenciales de acceso</h5>
            <table class="table table-bordered table-sm">
                <thead class="table-dark"><tr><th>Rol</th><th>Email</th><th>Contraseña</th></tr></thead>
                <tbody>
                    <tr><td>Admin</td><td><code>admin@campana.com</code></td><td><code>admin123</code></td></tr>
                    <tr><td>Referente</td><td><code>referente@campana.com</code></td><td><code>ref123</code></td></tr>
                    <tr><td>Militante</td><td><code>militante@campana.com</code></td><td><code>mil123</code></td></tr>
                </tbody>
            </table>

            <div class="alert alert-warning mt-3">
                <strong>Importante:</strong> Cambiá las contraseñas después del primer login.
                Este archivo <code>instalador.php</code> quedará bloqueado automáticamente.
            </div>

            <a href="/index.php" class="btn btn-primary w-100 mt-2">
                Ir al login →
            </a>
        </div>
    </div>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
