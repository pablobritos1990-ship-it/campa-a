<?php
require_once '../includes/auth.php';
require_once '../includes/funciones.php';
require_once '../config/db.php';
verificar_sesion();

$db  = obtener_db();
$uid = usuario_id();
$rol = $_SESSION['rol'];
$cid = circuito_id();

// ── Filtros ──────────────────────────────────────────────────────────────────
$filtro_nombre    = trim($_GET['nombre']    ?? '');
$filtro_intencion = trim($_GET['intencion'] ?? '');
$filtro_circuito  = trim($_GET['circuito']  ?? '');
$filtro_barrio    = trim($_GET['barrio']    ?? '');
$pagina           = max(1, (int)($_GET['pagina'] ?? 1));

// Construir WHERE según rol y filtros
$where   = ['1=1'];
$params  = [];

if ($rol === 'referente' && $cid) {
    $where[]  = 'c.circuito_id = ?';
    $params[] = $cid;
} elseif ($rol === 'militante') {
    $where[]  = 'c.creado_por = ?';
    $params[] = $uid;
}
if ($filtro_nombre) {
    $where[]  = "(c.nombre LIKE ? OR c.apellido LIKE ? OR c.dni LIKE ?)";
    $like     = '%' . $filtro_nombre . '%';
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($filtro_intencion) {
    $where[]  = 'c.intencion_voto = ?';
    $params[] = $filtro_intencion;
}
if ($filtro_circuito && es_admin()) {
    $where[]  = 'c.circuito_id = ?';
    $params[] = $filtro_circuito;
}
if ($filtro_barrio) {
    $where[]  = 'c.barrio LIKE ?';
    $params[] = '%' . $filtro_barrio . '%';
}

$sql_where = implode(' AND ', $where);

// Contar total para paginación
$total = $db->prepare("SELECT COUNT(*) FROM contactos c WHERE $sql_where");
$total->execute($params);
$total_registros = (int)$total->fetchColumn();

$pag   = paginar($total_registros, $pagina);
$stmt  = $db->prepare("
    SELECT c.*, ci.nombre AS circuito_nombre
    FROM contactos c
    LEFT JOIN circuitos ci ON ci.id = c.circuito_id
    WHERE $sql_where
    ORDER BY c.apellido, c.nombre
    LIMIT ? OFFSET ?
");
$stmt->execute(array_merge($params, [$pag['por_pagina'], $pag['offset']]));
$contactos = $stmt->fetchAll();

// Lista de circuitos para el filtro (solo admin)
$circuitos = $db->query("SELECT id, nombre FROM circuitos ORDER BY nombre")->fetchAll();

$titulo_pagina = 'Contactos';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-people"></i> Contactos</h4>
    <div class="d-flex gap-2">
        <a href="/contactos/importar.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-upload"></i> Importar CSV
        </a>
        <a href="/contactos/nuevo.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Nuevo contacto
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <input type="text" name="nombre" class="form-control form-control-sm"
                       placeholder="Nombre, apellido o DNI"
                       value="<?= limpiar($filtro_nombre) ?>">
            </div>
            <div class="col-sm-4 col-md-2">
                <select name="intencion" class="form-select form-select-sm">
                    <option value="">Todas intenciones</option>
                    <option value="vota_nuestro" <?= $filtro_intencion === 'vota_nuestro' ? 'selected' : '' ?>>Vota nuestro</option>
                    <option value="vota_otro"    <?= $filtro_intencion === 'vota_otro'    ? 'selected' : '' ?>>Vota otro</option>
                    <option value="indeciso"     <?= $filtro_intencion === 'indeciso'     ? 'selected' : '' ?>>Indeciso</option>
                    <option value="no_vota"      <?= $filtro_intencion === 'no_vota'      ? 'selected' : '' ?>>No vota</option>
                    <option value="no_responde"  <?= $filtro_intencion === 'no_responde'  ? 'selected' : '' ?>>No responde</option>
                </select>
            </div>
            <?php if (es_admin()): ?>
            <div class="col-sm-4 col-md-2">
                <select name="circuito" class="form-select form-select-sm">
                    <option value="">Todos los circuitos</option>
                    <?php foreach ($circuitos as $ci): ?>
                    <option value="<?= $ci['id'] ?>" <?= $filtro_circuito == $ci['id'] ? 'selected' : '' ?>>
                        <?= limpiar($ci['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-sm-4 col-md-2">
                <input type="text" name="barrio" class="form-control form-control-sm"
                       placeholder="Barrio" value="<?= limpiar($filtro_barrio) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search"></i> Filtrar
                </button>
                <a href="/contactos/listado.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <small class="text-muted"><?= $total_registros ?> contacto(s) encontrado(s)</small>
        <?= html_paginacion($pag['total_paginas'], $pag['pagina'],
            '/contactos/listado.php?' . http_build_query(array_filter([
                'nombre'    => $filtro_nombre,
                'intencion' => $filtro_intencion,
                'circuito'  => $filtro_circuito,
                'barrio'    => $filtro_barrio,
            ]))) ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th class="d-none d-md-table-cell">DNI</th>
                    <th class="d-none d-md-table-cell">Teléfono</th>
                    <th class="d-none d-lg-table-cell">Barrio</th>
                    <th class="d-none d-lg-table-cell">Circuito</th>
                    <th>Intención</th>
                    <th class="d-none d-md-table-cell">Apoyo</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($contactos)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Sin resultados</td></tr>
            <?php else: ?>
                <?php foreach ($contactos as $c): ?>
                <tr>
                    <td>
                        <a href="/contactos/ver.php?id=<?= $c['id'] ?>" class="text-decoration-none fw-semibold">
                            <?= limpiar($c['apellido'] . ', ' . $c['nombre']) ?>
                        </a>
                    </td>
                    <td class="d-none d-md-table-cell"><?= limpiar($c['dni'] ?? '-') ?></td>
                    <td class="d-none d-md-table-cell"><?= limpiar($c['telefono_movil'] ?? '-') ?></td>
                    <td class="d-none d-lg-table-cell"><?= limpiar($c['barrio'] ?? '-') ?></td>
                    <td class="d-none d-lg-table-cell"><?= limpiar($c['circuito_nombre'] ?? '-') ?></td>
                    <td><?= badge_intencion($c['intencion_voto']) ?></td>
                    <td class="d-none d-md-table-cell">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="bi bi-star<?= $s <= $c['nivel_apoyo'] ? '-fill text-warning' : '' ?>"></i>
                        <?php endfor; ?>
                    </td>
                    <td class="text-end">
                        <a href="/contactos/ver.php?id=<?= $c['id'] ?>"
                           class="btn btn-sm btn-outline-info py-0" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="/contactos/editar.php?id=<?= $c['id'] ?>"
                           class="btn btn-sm btn-outline-primary py-0" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['total_paginas'] > 1): ?>
    <div class="card-footer">
        <?= html_paginacion($pag['total_paginas'], $pag['pagina'],
            '/contactos/listado.php?' . http_build_query(array_filter([
                'nombre'    => $filtro_nombre,
                'intencion' => $filtro_intencion,
                'circuito'  => $filtro_circuito,
                'barrio'    => $filtro_barrio,
            ]))) ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
