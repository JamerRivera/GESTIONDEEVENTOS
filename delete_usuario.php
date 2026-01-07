<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

// Sólo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ver_usuarios.php');
    exit;
}

// Verificar CSRF one-time
$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token_once($token)) {
    header('Location: ver_usuarios.php?error=' . urlencode('Token CSRF inválido o ya usado'));
    exit;
}

// Validar id
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    header('Location: ver_usuarios.php?error=' . urlencode('ID de usuario inválido'));
    exit;
}

// Evitar que el admin se borre a sí mismo
if (isset($_SESSION['id']) && intval($_SESSION['id']) === $id) {
    header('Location: ver_usuarios.php?error=' . urlencode('No puedes eliminar tu propia cuenta'));
    exit;
}

require_once __DIR__ . '/conec.php';

// Comprobar si el usuario creó eventos (bloquea la eliminación)
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM eventos WHERE creado_por = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($res && intval($res['cnt']) > 0) {
    header('Location: ver_usuarios.php?error=' . urlencode('No se puede eliminar: el usuario tiene eventos creados. Reasigna o elimina esos eventos primero.'));
    exit;
}

// Si el usuario es admin, comprobar que no sea el último admin
$stmt = $conn->prepare("SELECT permiso_id FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row && intval($row['permiso_id']) === 1) {
    $r2 = $conn->query("SELECT COUNT(*) AS admins FROM usuarios WHERE permiso_id = 1");
    $cntAdmins = 0;
    if ($r2) {
        $a = $r2->fetch_assoc();
        $cntAdmins = intval($a['admins']);
    }
    if ($cntAdmins <= 1) {
        header('Location: ver_usuarios.php?error=' . urlencode('No se puede eliminar: es el único administrador restante.'));
        exit;
    }
}

// Intentar eliminar (evento_estudiante tiene ON DELETE CASCADE, por eso no se comprueba)
$del = $conn->prepare('DELETE FROM usuarios WHERE id = ?');
$del->bind_param('i', $id);
if ($del->execute()) {
    $del->close();
    $conn->close();
    header('Location: ver_usuarios.php?ok=' . urlencode('Usuario eliminado correctamente'));
    exit;
} else {
    $err = $conn->error;
    $del->close();
    $conn->close();
    header('Location: ver_usuarios.php?error=' . urlencode('No se pudo eliminar usuario: ' . $err));
    exit;
}

?>
