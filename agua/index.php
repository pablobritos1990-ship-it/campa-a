<?php
session_start();
if (!empty($_SESSION['agua_usuario_id'])) {
    header('Location: /agua/dashboard.php');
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
            $_SESSION['agua_usuario_id'] = $usuario['id'];
            $_SESSION['agua_nombre']     = $usuario['nombre'];
            $_SESSION['agua_email']      = $usuario['email'];
            $_SESSION['agua_rol']        = $usuario['rol'];
            session_regenerate_id(true);
            header('Location: /agua/dashboard.php');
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
    <title>Login — AguaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/agua/assets/style.css" rel="stylesheet">
</head>
<body class="login-wrap d-flex align-items-center justify-content-center p-3">
<div class="login-card w-100">
    <div class="text-center mb-4">
        <i class="bi bi-droplet-fill text-info" style="font-size:3rem"></i>
        <h2 class="text-white fw-bold mt-2">AguaGest</h2>
        <p class="text-white-50">Sistema de gestión de agua envasada</p>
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
                               placeholder="admin@agua.local" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-box-arrow-in-right"></i> Entrar
                </button>
            </form>
        </div>
    </div>
    <p class="text-center text-white-50 mt-3 small">
        ¿Primera vez? <a href="/agua/instalador.php" class="text-white">Ejecutar instalador</a>
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
