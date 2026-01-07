<?php
include("conec.php");

// Usar helper central para asegurar que sea admin
requireAdmin();

$es_admin = isAdmin();
$nombre = $_SESSION['nombre'] ?? '';
$permiso = $_SESSION['permiso'] ?? '';
$correo = $_SESSION['correo'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador</title>
    <link rel="stylesheet" href="static/css/panel_admin.css">
</head>
<body>
    <?php include("templates/panel_admin.html"); ?>
    <script src="static/js/panel_admin.js"></script>
</body>
</html>

