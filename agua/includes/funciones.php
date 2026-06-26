<?php
function formatear_moneda(float $monto): string {
    return '$' . number_format($monto, 2, ',', '.');
}

function formatear_fecha(string $fecha): string {
    if (!$fecha) return '-';
    return date('d/m/Y', strtotime($fecha));
}

function formatear_fecha_hora(string $fecha): string {
    if (!$fecha) return '-';
    return date('d/m/Y H:i', strtotime($fecha));
}

function estado_badge(string $estado): string {
    $map = [
        'pendiente'   => 'warning',
        'confirmada'  => 'info',
        'entregada'   => 'success',
        'cancelada'   => 'danger',
        'planificado' => 'secondary',
        'en_curso'    => 'primary',
        'completado'  => 'success',
    ];
    $color = $map[$estado] ?? 'secondary';
    $label = ucfirst(str_replace('_', ' ', $estado));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

function rol_badge(string $rol): string {
    $map = [
        'admin'       => 'danger',
        'vendedor'    => 'primary',
        'repartidor'  => 'success',
    ];
    $color = $map[$rol] ?? 'secondary';
    return "<span class=\"badge bg-{$color}\">" . ucfirst($rol) . "</span>";
}

function tipo_bidon_badge(int $litros): string {
    $color = $litros === 20 ? 'primary' : 'info';
    return "<span class=\"badge bg-{$color}\">{$litros}L</span>";
}

function obtener_stock(PDO $db): array {
    return $db->query("
        SELECT p.id, p.nombre, p.litros, p.precio_venta, COALESCE(s.cantidad, 0) AS cantidad
        FROM productos p
        LEFT JOIN stock s ON s.producto_id = p.id
        WHERE p.activo = 1
        ORDER BY p.litros ASC
    ")->fetchAll();
}

function actualizar_stock(PDO $db, int $producto_id, int $delta): void {
    $db->exec("INSERT OR IGNORE INTO stock (producto_id, cantidad) VALUES ({$producto_id}, 0)");
    $db->prepare("UPDATE stock SET cantidad = MAX(0, cantidad + ?), ultima_actualizacion = CURRENT_TIMESTAMP WHERE producto_id = ?")
       ->execute([$delta, $producto_id]);
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
