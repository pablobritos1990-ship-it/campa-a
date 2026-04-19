<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$rol = $_SESSION['rol'];
$cid = circuito_id();

$filtro_circuito  = $_GET['circuito']  ?? '';
$filtro_intencion = $_GET['intencion'] ?? '';
$filtro_votaria   = trim($_GET['votaria'] ?? '');

// Si se pide descarga, generar CSV
if (isset($_GET['descargar'])) {
    $where  = ['1=1'];
    $params = [];

    if ($rol === 'referente' && $cid) {
        $where[]  = 'c.circuito_id = ?';
        $params[] = $cid;
    }
    if ($filtro_circuito && es_admin()) {
        $where[]  = 'c.circuito_id = ?';
        $params[] = $filtro_circuito;
    }
    if ($filtro_intencion) {
        $where[]  = 'c.intencion_voto = ?';
        $params[] = $filtro_intencion;
    }
    if ($filtro_votaria) {
        $where[]  = 'c.votaria_a LIKE ?';
        $params[] = '%' . $filtro_votaria . '%';
    }

    $sql_where = implode(' AND ', $where);
    $stmt = $db->prepare("
        SELECT c.nombre, c.apellido, c.dni, c.fecha_nacimiento,
               c.telefono_movil, c.telefono_fijo, c.email, c.whatsapp,
               c.calle, c.numero, c.barrio, c.localidad, c.codigo_postal,
               c.intencion_voto, c.votaria_a, c.nivel_apoyo,
               c.es_referente, c.asiste_reuniones, c.compromiso_voto,
               c.medio_contacto_preferido, c.observaciones,
               ci.nombre AS circuito,
               u.nombre AS creado_por,
               c.created_at
        FROM contactos c
        LEFT JOIN circuitos ci ON ci.id = c.circuito_id
        LEFT JOIN usuarios u   ON u.id  = c.creado_por
        WHERE $sql_where
        ORDER BY c.apellido, c.nombre
    ");
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    // Encabezados HTTP para descarga
    $nombre_archivo = 'contactos_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
    header('Pragma: no-cache');

    $out = fopen('php://output', 'w');
    // BOM para que Excel reconozca UTF-8
    fputs($out, "\xEF\xBB\xBF");

    // Encabezado del CSV
    fputcsv($out, [
        'Nombre', 'Apellido', 'DNI', 'Fecha Nac.', 'Celular', 'Teléfono Fijo',
        'Email', 'WhatsApp', 'Calle', 'Número', 'Barrio', 'Localidad', 'CP',
        'Intención Voto', 'Votaría a', 'Nivel Apoyo',
        'Es Referente', 'Asiste Reuniones', 'Comprometió Voto',
        'Contacto Preferido', 'Observaciones', 'Circuito', 'Creado Por', 'Fecha Alta',
    ]);

    foreach ($filas as $f) {
        fputcsv($out, [
            $f['nombre'],             $f['apellido'],
            $f['dni'],                $f['fecha_nacimiento'],
            $f['telefono_movil'],     $f['telefono_fijo'],
            $f['email'],              $f['whatsapp'],
            $f['calle'],              $f['numero'],
            $f['barrio'],             $f['localidad'],
            $f['codigo_postal'],      $f['intencion_voto'],
            $f['votaria_a'],          $f['nivel_apoyo'],
            $f['es_referente'] ? 'Sí' : 'No',
            $f['asiste_reuniones'] ? 'Sí' : 'No',
            $f['compromiso_voto'] ? 'Sí' : 'No',
            $f['medio_contacto_preferido'],
            $f['observaciones'],      $f['circuito'],
            $f['creado_por'],         $f['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

// Vista previa del conteo antes de descargar
$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();

// Contar cuántos resultaría con los filtros actuales
$where_prev  = ['1=1'];
$params_prev = [];
if ($rol === 'referente' && $cid) { $where_prev[] = 'circuito_id = ?'; $params_prev[] = $cid; }
if ($filtro_circuito && es_admin()) { $where_prev[] = 'circuito_id = ?'; $params_prev[] = $filtro_circuito; }
if ($filtro_intencion) { $where_prev[] = 'intencion_voto = ?'; $params_prev[] = $filtro_intencion; }
if ($filtro_votaria)   { $where_prev[] = 'votaria_a LIKE ?'; $params_prev[] = '%' . $filtro_votaria . '%'; }
$stmt_cnt = $db->prepare("SELECT COUNT(*) FROM contactos WHERE " . implode(' AND ', $where_prev));
$stmt_cnt->execute($params_prev);
$total_preview = $stmt_cnt->fetchColumn();

$titulo_pagina = 'Exportar CSV';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-download"></i> Exportar contactos a CSV</h4>
</div>

<div class="card shadow-sm" style="max-width:600px">
    <div class="card-header"><i class="bi bi-funnel"></i> Filtros de exportación</div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <?php if (es_admin()): ?>
            <div class="col-sm-6">
                <label class="form-label">Circuito</label>
                <select name="circuito" class="form-select">
                    <option value="">Todos los circuitos</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $filtro_circuito == $ci['id'] ? 'selected' : '' ?>><?= limpiar($ci['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-sm-6">
                <label class="form-label">Intención de voto</label>
                <select name="intencion" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach (['vota_nuestro'=>'Vota nuestro','vota_otro'=>'Vota otro','indeciso'=>'Indeciso','no_vota'=>'No vota','no_responde'=>'No responde'] as $v=>$t): ?>
                    <option value="<?= $v ?>" <?= $filtro_intencion === $v ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label">Votaría a (contiene)</label>
                <input type="text" name="votaria" class="form-control"
                       value="<?= limpiar($filtro_votaria) ?>"
                       placeholder="Ej: Martínez">
            </div>
            <div class="col-12 d-flex gap-2 align-items-center">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i> Previsualizar
                </button>
                <?php if ($total_preview > 0): ?>
                <a href="?descargar=1&circuito=<?= urlencode($filtro_circuito) ?>&intencion=<?= urlencode($filtro_intencion) ?>&votaria=<?= urlencode($filtro_votaria) ?>"
                   class="btn btn-success">
                    <i class="bi bi-file-earmark-arrow-down"></i>
                    Descargar CSV (<?= $total_preview ?> registros)
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <?php if ($filtro_circuito || $filtro_intencion || $filtro_votaria || true): ?>
    <div class="card-footer text-muted">
        <i class="bi bi-info-circle"></i>
        Con los filtros actuales: <strong><?= $total_preview ?></strong> contactos a exportar.
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
