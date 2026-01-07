<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

require_once('conec.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ver_usuarios.php');
    exit;
}

// Verificar CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!function_exists('verify_csrf_token_once') || !verify_csrf_token_once($csrf)) {
    die('Token CSRF inválido');
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    die('ID inválido');
}

// Verificar existencia
$stmt = $conn->prepare("SELECT id, nombre, correo FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows !== 1) {
    die('Usuario no encontrado');
}
$user = $res->fetch_assoc();
$stmt->close();

// Generar contraseña provisional de 8 caracteres alfanuméricos (segura)
$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
$temp = '';
$max = strlen($chars) - 1;
for ($i = 0; $i < 8; $i++) {
    $temp .= $chars[random_int(0, $max)];
}
$hash = password_hash($temp, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE usuarios SET contrasena = ?, reset_forzado = 1 WHERE id = ?");
$stmt->bind_param('si', $hash, $id);
if (!$stmt->execute()) {
    die('Error al actualizar contraseña: ' . $conn->error);
}
$stmt->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contraseña provisional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <base href="/proyectoaula/">
</head>
<body class="p-4">
    <div class="container">
        <h1 class="mb-3">Contraseña provisional generada</h1>
        <p>Se ha restablecido la contraseña para <strong><?= htmlspecialchars($user['nombre']) ?></strong> (<?= htmlspecialchars($user['correo']) ?>).</p>
        <div class="alert alert-info">
            Contraseña provisional (compártela con el usuario): <strong id="tempPwd"><?= htmlspecialchars($temp) ?></strong>
        </div>
        <p class="text-muted">La contraseña mostrada es temporal. El usuario deberá cambiarla después de iniciar sesión.</p>
        <a href="ver_usuarios.php" class="btn btn-primary">Ir a lista de usuarios</a>
    </div>
</body>
</html>
