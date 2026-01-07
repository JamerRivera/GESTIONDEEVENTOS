<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

require_once('conec.php');

// Manejar POST (actualizar usuario)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF (one-time)
    $csrf = $_POST['csrf_token'] ?? '';
    if (!function_exists('verify_csrf_token_once') || !verify_csrf_token_once($csrf)) {
        http_response_code(400);
        $error = 'Token CSRF inválido.';
    } else {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
    $permiso_id = isset($_POST['permiso_id']) ? intval($_POST['permiso_id']) : 2;

    if ($id <= 0 || $nombre === '' || $correo === '') {
        $error = 'Datos incompletos.';
    } else {
        // Comprobar si el correo ya existe en otro usuario
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE correo = ? AND id != ?");
        $stmt->bind_param('si', $correo, $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $error = 'El correo ya está registrado en otro usuario.';
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET nombre = ?, correo = ?, permiso_id = ? WHERE id = ?");
            $stmt->bind_param('ssii', $nombre, $correo, $permiso_id, $id);
            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();
                header('Location: ver_usuarios.php');
                exit;
            } else {
                $error = 'Error al actualizar usuario: ' . $conn->error;
            }
        }
    }
    }
}

// Si GET, mostrar formulario
$user = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT id, nombre, correo, permiso_id FROM usuarios WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
    } else {
        die('Usuario no encontrado.');
    }
    $stmt->close();
}

// Cargar permisos dinámicamente para el select
$permisos = [];
$resP = $conn->query("SELECT id, permiso FROM permisos ORDER BY id");
if ($resP) {
    while ($row = $resP->fetch_assoc()) {
        $permisos[intval($row['id'])] = $row['permiso'];
    }
}
// Mapear nombres si helper disponible
if (file_exists(__DIR__ . '/templates/partials/layout_helpers.php')) {
    require_once __DIR__ . '/templates/partials/layout_helpers.php';
    foreach ($permisos as $pid => $pname) {
        $permisos[$pid] = role_display_name($pname);
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <base href="/proyectoaula/">
</head>
<body class="p-4">
    <div class="container">
        <h1 class="mb-3">Editar usuario</h1>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <form method="post" action="editar_usuario.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(function_exists('generate_csrf_token') ? generate_csrf_token() : '') ?>">
                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input class="form-control" name="nombre" value="<?= htmlspecialchars($user['nombre']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Correo</label>
                    <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($user['correo']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rol</label>
                    <select name="permiso_id" class="form-select">
                        <?php foreach ($permisos as $pid => $pname): ?>
                            <option value="<?= $pid ?>" <?= ($user && $user['permiso_id'] == $pid) ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($pname)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3 text-muted">La contraseña no puede editarse aquí. Usa 'Resetear contraseña' desde la lista para generar una provisional de 8 caracteres alfanuméricos.</div>
                <button class="btn btn-primary">Guardar cambios</button>
                <a href="ver_usuarios.php" class="btn btn-secondary ms-2">Volver</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
