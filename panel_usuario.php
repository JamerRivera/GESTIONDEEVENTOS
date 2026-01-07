<?php
include("conec.php");

// Requerir que el usuario haya iniciado sesión
requireLogin();

$es_admin = isAdmin();
$nombre = $_SESSION['nombre'] ?? '';
$correo = $_SESSION['correo'] ?? '';
$usuario_id = $_SESSION['id'] ?? 0;
$permiso = $_SESSION['permiso'] ?? '';

// Cargar la plantilla HTML
include("templates/panel_usuario.html");

$conn->close();
?>
