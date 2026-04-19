<?php
// Conexión PDO a la base de datos SQLite

define('DB_PATH', __DIR__ . '/../data/campana.db');

// Retorna una instancia singleton de PDO
function obtener_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL'); // Mejor rendimiento en concurrencia
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;padding:20px;color:red">
                <h2>Error de base de datos</h2><p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>¿Ejecutaste <a href="/instalador.php">instalador.php</a>?</p></div>');
        }
    }
    return $pdo;
}
