<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

// Incluir archivo de conexión
require_once("conec.php");

// Cargar lista de permisos dinámicamente
$permisos = [];
$resPerm = $conn->query("SELECT id, permiso FROM permisos ORDER BY id");
if ($resPerm) {
    while ($r = $resPerm->fetch_assoc()) {
        $permisos[intval($r['id'])] = $r['permiso'];
    }
}
// Mapear a nombres legibles si existe helper
if (file_exists(__DIR__ . '/templates/partials/layout_helpers.php')) {
    require_once __DIR__ . '/templates/partials/layout_helpers.php';
    foreach ($permisos as $pid => $pname) {
        $permisos[$pid] = role_display_name($pname);
    }
}

// Consulta actualizada para coincidir con la estructura de la tabla
$sql = "SELECT id, nombre, correo, permiso_id FROM usuarios ORDER BY nombre";
$resultado = $conn->query($sql);

if (!$resultado) {
    die("Error en la consulta: " . $conn->error);
}

include("templates/ver_usuarios.html");

$conn->close();
?>
