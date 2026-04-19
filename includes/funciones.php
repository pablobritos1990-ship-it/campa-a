<?php
// Funciones helper reutilizables en toda la aplicación

// Sanitiza texto para salida HTML
function limpiar(string $v): string {
    return trim(htmlspecialchars($v, ENT_QUOTES, 'UTF-8'));
}

// Convierte fecha Y-m-d a formato legible d/m/Y
function formato_fecha(?string $f): string {
    if (!$f) return '-';
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d ? $d->format('d/m/Y') : $f;
}

// Calcula edad en años desde una fecha de nacimiento
function calcular_edad(?string $nac): string {
    if (!$nac) return '-';
    try {
        return (new DateTime($nac))->diff(new DateTime())->y . ' años';
    } catch (Exception $e) {
        return '-';
    }
}

// Genera alerta Bootstrap dismissible
function alerta(string $tipo, string $msg): string {
    $tipos = ['success', 'danger', 'warning', 'info'];
    $tipo  = in_array($tipo, $tipos) ? $tipo : 'info';
    return '<div class="alert alert-' . $tipo . ' alert-dismissible fade show" role="alert">'
         . htmlspecialchars($msg)
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

// Badge de color según intención de voto
function badge_intencion(string $v): string {
    $colores = [
        'vota_nuestro' => 'success',
        'vota_otro'    => 'danger',
        'indeciso'     => 'warning text-dark',
        'no_vota'      => 'secondary',
        'no_responde'  => 'dark',
    ];
    $textos = [
        'vota_nuestro' => 'Vota nuestro',
        'vota_otro'    => 'Vota otro',
        'indeciso'     => 'Indeciso',
        'no_vota'      => 'No vota',
        'no_responde'  => 'No responde',
    ];
    $c = $colores[$v] ?? 'secondary';
    $t = $textos[$v]  ?? $v;
    return '<span class="badge bg-' . $c . '">' . $t . '</span>';
}

// Badge para estado de tarea
function badge_estado_tarea(string $e): string {
    $map = [
        'pendiente'  => 'warning text-dark',
        'en_curso'   => 'primary',
        'completada' => 'success',
        'cancelada'  => 'secondary',
    ];
    return '<span class="badge bg-' . ($map[$e] ?? 'secondary') . '">' . ucfirst($e) . '</span>';
}

// Genera opciones HTML para <select> a partir de un array clave=>valor
function opciones_select(array $opts, $sel = null): string {
    $h = '';
    foreach ($opts as $v => $t) {
        $s  = ((string)$v === (string)$sel) ? ' selected' : '';
        $h .= '<option value="' . limpiar((string)$v) . '"' . $s . '>' . limpiar((string)$t) . '</option>';
    }
    return $h;
}

// Datos de paginación: retorna offset, página actual, total de páginas
function paginar(int $total, int $pag, int $por_pag = 20): array {
    $total_pags = max(1, (int)ceil($total / $por_pag));
    $pag        = max(1, min($pag, $total_pags));
    return [
        'pagina'        => $pag,
        'total_paginas' => $total_pags,
        'offset'        => ($pag - 1) * $por_pag,
        'por_pagina'    => $por_pag,
    ];
}

// HTML de paginación Bootstrap
function html_paginacion(int $total_pags, int $pag_actual, string $url_base): string {
    if ($total_pags <= 1) return '';
    $h = '<nav aria-label="Paginación"><ul class="pagination pagination-sm justify-content-center mb-0">';
    for ($i = 1; $i <= $total_pags; $i++) {
        $a = ($i === $pag_actual) ? ' active' : '';
        $h .= '<li class="page-item' . $a . '"><a class="page-link" href="' . $url_base . '&pagina=' . $i . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}
