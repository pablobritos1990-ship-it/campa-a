<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();
verificar_rol(['admin', 'referente']);

$db  = obtener_db();
$uid = usuario_id();
$cid = circuito_id();

$error       = '';
$exito       = '';
$preview     = [];
$encabezados = [];
$campos_db   = [
    'nombre', 'apellido', 'dni', 'fecha_nacimiento',
    'telefono_movil', 'telefono_fijo', 'email', 'whatsapp',
    'calle', 'numero', 'barrio', 'localidad', 'codigo_postal',
    'intencion_voto', 'votaria_a', 'observaciones',
];

// Columna de mapeo enviada tras ver la previsualización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_importacion'])) {
    $archivo_tmp = $_SESSION['importar_tmp'] ?? '';
    $mapeo       = $_POST['mapeo'] ?? [];

    if (!$archivo_tmp || !file_exists($archivo_tmp)) {
        $error = 'El archivo temporal ya no existe. Volvé a subirlo.';
    } else {
        $fh = fopen($archivo_tmp, 'r');
        fgetcsv($fh); // Saltar encabezado

        $circuito_importar = (int)($_POST['circuito_importar'] ?? $cid ?? 0);
        $insertados = 0;
        $errores    = 0;

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO contactos
                    (nombre, apellido, dni, fecha_nacimiento,
                     telefono_movil, telefono_fijo, email, whatsapp,
                     calle, numero, barrio, localidad, codigo_postal,
                     intencion_voto, votaria_a, observaciones,
                     circuito_id, creado_por)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");

            while (($fila = fgetcsv($fh)) !== false) {
                $datos = [];
                foreach ($campos_db as $campo) {
                    $idx = isset($mapeo[$campo]) ? (int)$mapeo[$campo] : -1;
                    $datos[$campo] = ($idx >= 0 && isset($fila[$idx])) ? trim($fila[$idx]) : null;
                }
                if (empty($datos['nombre']) || empty($datos['apellido'])) {
                    $errores++;
                    continue;
                }
                $intentos_validos = ['vota_nuestro','vota_otro','indeciso','no_vota','no_responde'];
                if (!in_array($datos['intencion_voto'], $intentos_validos)) {
                    $datos['intencion_voto'] = 'no_responde';
                }
                $stmt->execute([
                    $datos['nombre'],             $datos['apellido'],
                    $datos['dni'],                $datos['fecha_nacimiento'],
                    $datos['telefono_movil'],     $datos['telefono_fijo'],
                    $datos['email'],              $datos['whatsapp'],
                    $datos['calle'],              $datos['numero'],
                    $datos['barrio'],             $datos['localidad'],
                    $datos['codigo_postal'],      $datos['intencion_voto'],
                    $datos['votaria_a'],           $datos['observaciones'],
                    $circuito_importar ?: null,   $uid,
                ]);
                $insertados++;
            }
            $db->commit();
            fclose($fh);
            unlink($archivo_tmp);
            unset($_SESSION['importar_tmp']);
            $exito = "Importación completada: $insertados contactos insertados" . ($errores ? ", $errores filas omitidas por falta de nombre/apellido." : '.');
        } catch (PDOException $e) {
            $db->rollBack();
            fclose($fh);
            $error = 'Error al insertar: ' . $e->getMessage();
        }
    }
}

// Subida del CSV para previsualización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_csv'])) {
    $archivo = $_FILES['archivo_csv'];
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error al subir el archivo.';
    } else {
        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $error = 'Solo se aceptan archivos CSV (.csv).';
        } else {
            $tmp_path = sys_get_temp_dir() . '/importar_' . uniqid() . '.csv';
            move_uploaded_file($archivo['tmp_name'], $tmp_path);
            $_SESSION['importar_tmp'] = $tmp_path;

            $fh          = fopen($tmp_path, 'r');
            $encabezados = fgetcsv($fh) ?: [];
            // Previsualizar primeras 5 filas
            $count = 0;
            while (($fila = fgetcsv($fh)) !== false && $count < 5) {
                $preview[] = $fila;
                $count++;
            }
            fclose($fh);
        }
    }
}

$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();

$titulo_pagina = 'Importar contactos';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-upload"></i> Importar contactos (CSV)</h4>
    <a href="/contactos/listado.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<?php if ($error) echo alerta('danger', $error); ?>
<?php if ($exito) echo alerta('success', $exito); ?>

<?php if (empty($encabezados)): ?>
<!-- Paso 1: subir archivo -->
<div class="card shadow-sm" style="max-width:600px">
    <div class="card-header"><i class="bi bi-file-earmark-csv"></i> Paso 1: Subir archivo CSV</div>
    <div class="card-body">
        <p class="text-muted small">
            El archivo debe tener encabezados en la primera fila.
            Las columnas obligatorias son <strong>nombre</strong> y <strong>apellido</strong>.
        </p>
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Archivo CSV</label>
                <input type="file" name="archivo_csv" class="form-control" accept=".csv" required>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-eye"></i> Vista previa
            </button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Paso 2: mapeo de columnas y previsualización -->
<div class="card shadow-sm mb-3">
    <div class="card-header"><i class="bi bi-table"></i> Paso 2: Vista previa (primeras 5 filas)</div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0">
            <thead class="table-dark">
                <tr>
                    <?php foreach ($encabezados as $h): ?>
                    <th><?= limpiar($h) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($preview as $fila): ?>
                <tr>
                    <?php foreach ($fila as $celda): ?>
                    <td><?= limpiar($celda) ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><i class="bi bi-arrow-left-right"></i> Paso 3: Mapear columnas y confirmar</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-2 mb-3">
                <?php foreach ($campos_db as $campo): ?>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold"><?= limpiar($campo) ?></label>
                    <select name="mapeo[<?= $campo ?>]" class="form-select form-select-sm">
                        <option value="-1">-- No importar --</option>
                        <?php foreach ($encabezados as $idx => $h): ?>
                        <option value="<?= $idx ?>"
                            <?php
                            // Autodetección por nombre similar
                            $h_lower = strtolower(trim($h));
                            $c_lower = strtolower($campo);
                            if ($h_lower === $c_lower || strpos($h_lower, $c_lower) !== false || strpos($c_lower, $h_lower) !== false) echo 'selected';
                            ?>>
                            <?= limpiar($h) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (es_admin()): ?>
            <div class="mb-3" style="max-width:300px">
                <label class="form-label">Asignar a circuito</label>
                <select name="circuito_importar" class="form-select">
                    <option value="">-- Sin asignar --</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $cid == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <input type="hidden" name="circuito_importar" value="<?= $cid ?>">
            <?php endif; ?>

            <div class="d-flex gap-2">
                <button type="submit" name="confirmar_importacion" value="1" class="btn btn-success">
                    <i class="bi bi-check-lg"></i> Confirmar importación
                </button>
                <a href="/contactos/importar.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
