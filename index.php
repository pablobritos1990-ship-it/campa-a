<?php
// Página de login
session_start();

// Si ya está logueado, redirigir al dashboard
if (!empty($_SESSION['usuario_id'])) {
    header('Location: /dashboard.php');
    exit;
}

require_once __DIR__ . '/config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = obtener_db();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1 LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            // Sesión válida: guardar datos necesarios
            $_SESSION['usuario_id']  = $usuario['id'];
            $_SESSION['nombre']      = $usuario['nombre'];
            $_SESSION['email']       = $usuario['email'];
            $_SESSION['rol']         = $usuario['rol'];
            $_SESSION['circuito_id'] = $usuario['circuito_id'];
            session_regenerate_id(true); // Prevenir session fixation
            header('Location: /dashboard.php');
            exit;
        } else {
            $error = 'Email o contraseña incorrectos.';
        }
    } else {
        $error = 'Completá todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Gestión Territorial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/style.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 100%); min-height: 100vh; }
        .login-card { max-width: 420px; margin: 0 auto; margin-top: 10vh; }
    </style>
</head>
<body>
<div class="container login-card">
    <div class="text-center mb-4">
        <i class="bi bi-geo-alt-fill text-white" style="font-size:3rem"></i>
        <h2 class="text-white fw-bold mt-2">Gestión Territorial</h2>
        <p class="text-white-50">Campaña Política</p>
    </div>
    <div class="card shadow-lg border-0">
        <div class="card-body p-4">
            <h5 class="card-title mb-4">Iniciar sesión</h5>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               placeholder="tu@email.com" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control"
                               placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-box-arrow-in-right"></i> Entrar
                </button>
            </form>
        </div>
    </div>
    <p class="text-center text-white-50 mt-3 small">
        ¿Primera vez? Ejecutá <a href="/instalador.php" class="text-white">instalador.php</a>
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
