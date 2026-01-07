<?php
require_once __DIR__ . '/auth.php';
requireAdminOrProfessor();
include("conec.php");

// Variables para la plantilla (debe proveer el controlador)
$nombre = $_SESSION['nombre'] ?? '';
$permiso = $_SESSION['permiso'] ?? '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Verificar CSRF
    $csrf = $_POST['csrf_token'] ?? '';
    if (!function_exists('verify_csrf_token_once') || !verify_csrf_token_once($csrf)) {
        $mensaje = 'Token CSRF inválido.';
        $tipo_mensaje = 'danger';
    } else {
    $nombre = $_POST["nombre"];
    $descripcion = $_POST["descripcion"];
    $ubicacion = $_POST["ubicacion"];
    $fecha_evento = $_POST["fecha_evento"];
    $creado_por = $_SESSION['id'];

    // Validar campos
    if (empty($nombre) || empty($descripcion) || empty($ubicacion) || empty($fecha_evento)) {
        $mensaje = "Todos los campos son requeridos";
        $tipo_mensaje = "danger";
    } else {
        // Insertar evento
        $sql = "INSERT INTO eventos (nombre, descripcion, Ubicacion, fecha_evento, creado_por) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nombre, $descripcion, $ubicacion, $fecha_evento, $creado_por);

        if ($stmt->execute()) {
            $mensaje = "Evento creado exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al crear el evento: " . $conn->error;
            $tipo_mensaje = "danger";
        }
        $stmt->close();
    }
    }
}

include("templates/crear_evento.html");
$conn->close();
?>





