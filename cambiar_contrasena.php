<?php
session_start();

// Requiere estar autenticado
if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}

require_once('conec.php');

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_SESSION['id']);
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    if ($password === '' || $confirm === '') {
        $mensaje = 'Completa ambos campos.';
    } elseif ($password !== $confirm) {
        $mensaje = 'Las contraseñas no coinciden.';
    } elseif (strlen($password) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE usuarios SET contrasena = ?, reset_forzado = 0 WHERE id = ?");
        $stmt->bind_param('si', $hash, $id);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            // Redirigir al panel una vez cambiada
            header('Location: panel_usuario.php');
            exit;
        } else {
            $mensaje = 'Error al actualizar la contraseña: ' . $conn->error;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambiar contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <base href="/proyectoaula/">
</head>
<body class="p-4">
    <div class="container">
        <h1 class="mb-3">Cambiar contraseña</h1>
        <?php if ($mensaje): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>
        <form method="post" action="cambiar_contrasena.php">
            <div class="mb-3">
                <label class="form-label">Nueva contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirmar contraseña</label>
                <input type="password" name="confirm" class="form-control" required>
            </div>
            <button class="btn btn-primary">Cambiar contraseña</button>
        </form>
    </div>
</body>
</html>
